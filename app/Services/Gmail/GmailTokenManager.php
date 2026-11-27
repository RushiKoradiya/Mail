<?php

namespace App\Services\Gmail;

use App\Exceptions\GmailReconnectRequiredException;
use App\Exceptions\GoogleOAuthException;
use App\Models\GmailAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GmailTokenManager
{
    public function __construct(private readonly GoogleOAuthService $oauth) {}

    /**
     * @param  array{access_token: string, expires_in: int, refresh_token?: string, scope?: string}  $tokens
     */
    public function saveConnection(User $user, array $tokens, string $googleEmail): GmailAccount
    {
        $grantedScopes = $tokens['scope'] ?? '';

        // Google's consent screen lets people untick the Gmail box.
        if (! Str::contains($grantedScopes, GoogleOAuthService::GMAIL_SCOPE)) {
            throw new GoogleOAuthException('MailMind needs access to Gmail. Please tick the Gmail permission on the Google screen.');
        }

        $account = $user->gmailAccount()->firstOrNew();

        return DB::transaction(function () use ($user, $account, $tokens, $grantedScopes, $googleEmail) {
            // Mail from a different Google account cannot be trashed or replied to any more.
            if ($account->exists && $account->google_email !== $googleEmail) {
                $user->emails()->delete();
                $user->syncRuns()->delete();
            }

            return $this->storeTokens($account, $tokens, $grantedScopes, $googleEmail);
        });
    }

    private function storeTokens(GmailAccount $account, array $tokens, string $grantedScopes, string $googleEmail): GmailAccount
    {
        $account->fill([
            'google_email' => $googleEmail,
            'access_token' => $tokens['access_token'],
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'granted_scopes' => $grantedScopes,
            'needs_reconnect' => false,
        ]);

        if (! empty($tokens['refresh_token'])) {
            $account->refresh_token = $tokens['refresh_token'];
        }

        if (empty($account->refresh_token)) {
            throw new GoogleOAuthException('Google did not grant offline access. Remove MailMind under your Google account permissions and connect again.');
        }

        $account->save();

        return $account;
    }

    public function accessTokenFor(GmailAccount $account, bool $forceRefresh = false): string
    {
        if ($account->needs_reconnect) {
            throw new GmailReconnectRequiredException;
        }

        if (! $forceRefresh && ! $account->accessTokenExpiresSoon()) {
            return $account->access_token;
        }

        try {
            $tokens = $this->oauth->refreshAccessToken($account->refresh_token);
        } catch (GmailReconnectRequiredException $exception) {
            $account->markAsNeedingReconnect();

            throw $exception;
        }

        $account->forceFill([
            'access_token' => $tokens['access_token'],
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
        ])->save();

        return $account->access_token;
    }
}
