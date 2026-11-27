<?php

namespace App\Services\Mail;

use App\Enums\SyncRange;
use App\Exceptions\GmailNotConnectedException;
use App\Exceptions\MailMindException;
use App\Exceptions\SyncAlreadyRunningException;
use App\Models\GmailAccount;
use App\Models\User;
use App\Services\Ai\AnalysisBatchResult;
use App\Services\Ai\EmailAnalyser;
use App\Services\Gmail\GmailClient;
use App\Services\Gmail\GmailMessageParser;
use App\Services\Gmail\ParsedGmailMessage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MailSyncService
{
    public function __construct(
        private readonly GmailClient $gmail,
        private readonly GmailMessageParser $parser,
        private readonly EmailAnalyser $analyser,
    ) {}

    public function sync(User $user, SyncRange $range): SyncResult
    {
        $account = $user->gmailAccount ?? throw new GmailNotConnectedException;

        // A full sync plus the AI pass can outlast PHP's default 30 second limit.
        set_time_limit(300);

        $lock = Cache::lock("mail-sync:{$user->id}", 300);

        if (! $lock->get()) {
            throw new SyncAlreadyRunningException;
        }

        $syncRun = $user->syncRuns()->create(['range' => $range, 'started_at' => now()]);

        try {
            [$newMessageIds, $hasMore] = $this->findNewMessageIds($account, $range);
            [$storedCount, $failedCount] = $this->storeMessages($user, $account, $newMessageIds);

            $analysis = $this->analyseNewMail($user);

            $result = new SyncResult($storedCount, $failedCount, $hasMore, $analysis->analysedCount, $analysis->wasRateLimited);

            $syncRun->update([
                'stored_count' => $storedCount,
                'failed_count' => $failedCount,
                'analysed_count' => $analysis->analysedCount,
                'has_more' => $hasMore,
                'finished_at' => now(),
            ]);

            $account->forceFill(['last_synced_at' => now()])->save();

            return $result;
        } catch (Throwable $exception) {
            $syncRun->update([
                'error_code' => $exception instanceof MailMindException ? $exception->errorCode() : 'unexpected',
                'finished_at' => now(),
            ]);

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * Walks the Gmail listing newest first and keeps ids we have not stored yet,
     * stopping once there is one more than the cap so we know if more remain.
     * If the newest pages are all stored already, a second pass starts just
     * before the oldest stored mail, so big mailboxes keep moving back in time.
     *
     * @return array{0: array<int, string>, 1: bool}
     */
    private function findNewMessageIds(GmailAccount $account, SyncRange $range): array
    {
        $cap = (int) config('mailmind.sync.cap_per_run');
        $query = $this->searchQuery($range);

        [$newMessageIds, $pagesLeft] = $this->scanListing($account, $query, $cap);

        if ($pagesLeft && count($newMessageIds) <= $cap) {
            $oldestStored = $account->user->emails()->min('received_at');

            if ($oldestStored !== null) {
                $olderQuery = $query.' before:'.CarbonImmutable::parse($oldestStored)->addDay()->format('Y/m/d');
                [$olderIds, $pagesLeft] = $this->scanListing($account, $olderQuery, $cap - count($newMessageIds));
                $newMessageIds = array_values(array_unique([...$newMessageIds, ...$olderIds]));
            }
        }

        $hasMore = count($newMessageIds) > $cap || $pagesLeft;

        return [array_slice($newMessageIds, 0, $cap), $hasMore];
    }

    /**
     * @return array{0: array<int, string>, 1: bool} new ids, and whether Gmail had pages we did not read
     */
    private function scanListing(GmailAccount $account, string $query, int $wanted): array
    {
        $maxPages = (int) config('mailmind.sync.max_list_pages');

        $newMessageIds = [];
        $pageToken = null;
        $pagesRead = 0;

        do {
            $page = $this->gmail->listMessageIds($account, $query, $pageToken, (int) config('mailmind.sync.list_page_size'));
            $pageToken = $page['next_page_token'];
            $pagesRead++;

            if ($page['ids'] === []) {
                continue;
            }

            $knownIds = $account->user->emails()
                ->whereIn('gmail_message_id', $page['ids'])
                ->pluck('gmail_message_id')
                ->all();

            array_push($newMessageIds, ...array_values(array_diff($page['ids'], $knownIds)));
        } while ($pageToken !== null && count($newMessageIds) <= $wanted && $pagesRead < $maxPages);

        return [$newMessageIds, $pageToken !== null];
    }

    /**
     * @param  array<int, string>  $messageIds
     * @return array{0: int, 1: int} stored and failed counts
     */
    private function storeMessages(User $user, GmailAccount $account, array $messageIds): array
    {
        if ($messageIds === []) {
            return [0, 0];
        }

        $messages = $this->gmail->getMessages($account, $messageIds);
        $storedCount = 0;

        foreach ($messages as $message) {
            try {
                if ($this->storeMessage($user, $this->parser->parse($message))) {
                    $storedCount++;
                }
            } catch (Throwable $exception) {
                Log::warning('Could not store Gmail message', [
                    'user_id' => $user->id,
                    'exception' => $exception::class,
                ]);
            }
        }

        return [$storedCount, count($messageIds) - $storedCount];
    }

    private function storeMessage(User $user, ParsedGmailMessage $message): bool
    {
        return DB::transaction(function () use ($user, $message) {
            // createOrFirst leans on the unique (user_id, gmail_message_id) index,
            // so two overlapping syncs can never store the same mail twice.
            $email = $user->emails()->createOrFirst(
                ['gmail_message_id' => $message->gmailMessageId],
                [
                    'gmail_thread_id' => $message->gmailThreadId,
                    'message_id_header' => $message->messageIdHeader,
                    'references_header' => $message->referencesHeader,
                    'sender_name' => $message->senderName,
                    'sender_email' => $message->senderEmail,
                    'reply_to_email' => $message->replyToEmail,
                    'to_recipients' => $message->toRecipients,
                    'subject' => $message->subject,
                    'snippet' => $message->snippet,
                    'category' => $message->category,
                    'label_ids' => $message->labelIds,
                    'received_at' => $message->receivedAt,
                ]
            );

            if (! $email->wasRecentlyCreated) {
                return false;
            }

            $email->body()->create([
                'body_text' => $message->bodyText,
                'body_html' => $message->bodyHtml,
            ]);

            return true;
        });
    }

    /**
     * The mail is already saved at this point, so nothing the AI step does may undo the sync.
     */
    private function analyseNewMail(User $user): AnalysisBatchResult
    {
        try {
            return $this->analyser->analyseNewestPending($user);
        } catch (Throwable $exception) {
            Log::warning('Mail analysis failed during sync', [
                'user_id' => $user->id,
                'exception' => $exception::class,
            ]);

            return new AnalysisBatchResult(0, false);
        }
    }

    private function searchQuery(SyncRange $range): string
    {
        $query = '-in:trash -in:drafts -in:sent -in:chats';
        $startsAt = $range->startsAt();

        if ($startsAt !== null) {
            $query .= ' after:'.$startsAt->format('Y/m/d');
        }

        return $query;
    }
}
