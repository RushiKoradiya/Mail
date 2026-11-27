<?php

namespace App\Services\Mail;

use App\Exceptions\GmailNotConnectedException;
use App\Models\User;
use App\Services\Gmail\GmailClient;

class MailDeletionService
{
    public function __construct(private readonly GmailClient $gmail) {}

    /**
     * Moves the user's mails to Gmail Trash, then removes from our database only
     * the ones Gmail confirmed. Ids that are not the user's are never touched.
     *
     * @param  array<int, int>  $emailIds
     * @return array{deleted: array<int, int>, failed: array<int, int>, not_found: array<int, int>}
     */
    public function delete(User $user, array $emailIds): array
    {
        $account = $user->gmailAccount ?? throw new GmailNotConnectedException;

        $ownedEmails = $user->emails()
            ->whereIn('id', $emailIds)
            ->pluck('gmail_message_id', 'id');

        $notFound = array_values(array_diff($emailIds, $ownedEmails->keys()->all()));

        if ($ownedEmails->isEmpty()) {
            return ['deleted' => [], 'failed' => [], 'not_found' => $notFound];
        }

        $trashResult = $this->gmail->trashMessages($account, $ownedEmails->values()->all());
        $emailIdsByGmailId = $ownedEmails->flip();

        $deleted = collect($trashResult['trashed'])->map(fn (string $gmailId) => (int) $emailIdsByGmailId[$gmailId])->values()->all();
        $failed = collect($trashResult['failed'])->map(fn (string $gmailId) => (int) $emailIdsByGmailId[$gmailId])->values()->all();

        if ($deleted !== []) {
            $user->emails()->whereIn('id', $deleted)->delete();
        }

        sort($deleted);
        sort($failed);

        return ['deleted' => $deleted, 'failed' => $failed, 'not_found' => $notFound];
    }
}
