<?php

namespace App\Services\Mail;

use App\Exceptions\GmailNotConnectedException;
use App\Exceptions\ReplyNotSavedException;
use App\Exceptions\ReplyRecipientMissingException;
use App\Models\Email;
use App\Models\Reply;
use App\Models\User;
use App\Services\Gmail\GmailClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email as MimeMessage;
use Throwable;

class ReplySender
{
    private const MAX_REFERENCES = 10;

    public function __construct(private readonly GmailClient $gmail) {}

    public function send(User $user, Email $email, string $body, bool $wasAiGenerated): Reply
    {
        $account = $user->gmailAccount ?? throw new GmailNotConnectedException;
        $recipient = $email->replyRecipient();

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new ReplyRecipientMissingException;
        }

        $message = (new MimeMessage)
            ->from(new Address($account->google_email, $user->name))
            ->to($recipient)
            ->subject($this->replySubject($email->subject))
            ->text($body);

        // Gmail threads a reply only when these headers point at the original message.
        if ($email->message_id_header) {
            $message->getHeaders()->addTextHeader('In-Reply-To', $email->message_id_header);
            $message->getHeaders()->addTextHeader('References', $this->referencesFor($email));
        }

        $sent = $this->gmail->sendRawMessage($account, $message->toString(), $email->gmail_thread_id);

        try {
            return $this->saveReply($user, $email, $body, $wasAiGenerated, $sent['id'] ?? null);
        } catch (Throwable $exception) {
            // The mail already left Gmail, so say so plainly instead of inviting a duplicate send.
            Log::error('Reply sent but not saved', [
                'email_id' => $email->id,
                'gmail_message_id' => $sent['id'] ?? null,
                'exception' => $exception::class,
            ]);

            throw new ReplyNotSavedException;
        }
    }

    private function saveReply(User $user, Email $email, string $body, bool $wasAiGenerated, ?string $gmailMessageId): Reply
    {
        return DB::transaction(function () use ($user, $email, $body, $wasAiGenerated, $gmailMessageId) {
            $reply = $email->replies()->create([
                'user_id' => $user->id,
                'body' => $body,
                'was_ai_generated' => $wasAiGenerated,
                'gmail_message_id' => $gmailMessageId,
                'sent_at' => now(),
            ]);

            $email->forceFill(['replied_at' => now()])->save();

            return $reply;
        });
    }

    private function replySubject(?string $subject): string
    {
        $subject = trim((string) $subject);

        return preg_match('/^re:/i', $subject) ? $subject : trim('Re: '.$subject);
    }

    private function referencesFor(Email $email): string
    {
        preg_match_all('/<[^>]+>/', (string) $email->references_header, $matches);

        $references = array_slice($matches[0], -(self::MAX_REFERENCES - 1));
        $references[] = $email->message_id_header;

        return implode(' ', array_unique($references));
    }
}
