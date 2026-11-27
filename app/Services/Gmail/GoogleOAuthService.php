<?php

namespace App\Services\Gmail;

use App\Exceptions\GmailReconnectRequiredException;
use App\Exceptions\GmailRequestException;
use App\Exceptions\GoogleOAuthException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleOAuthService
{
    private const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const GMAIL_SCOPE = 'https://www.googleapis.com/auth/gmail.modify';

    public function authorizationUrl(string $state): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::GMAIL_SCOPE,
            // Without offline + consent Google skips the refresh token on a reconnect.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /**
     * @return array{access_token: string, expires_in: int, refresh_token?: string, scope?: string}
     */
    public function exchangeCode(string $code): array
    {
        $response = $this->postToTokenEndpoint([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.google.redirect_uri'),
        ]);

        if ($response === null || $response->failed() || ! $response->json('access_token')) {
            Log::warning('Google code exchange failed', [
                'status' => $response?->status(),
                'error' => $response?->json('error'),
            ]);

            throw new GoogleOAuthException('Google sign in did not complete. Please try again.');
        }

        return $response->json();
    }

    /**
     * @return array{access_token: string, expires_in: int, scope?: string}
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        $response = $this->postToTokenEndpoint([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);

        if ($response === null) {
            throw new GmailRequestException(0);
        }

        // invalid_grant means the user revoked access or the token expired for good.
        if ($response->json('error') === 'invalid_grant') {
            throw new GmailReconnectRequiredException;
        }

        if ($response->failed() || ! $response->json('access_token')) {
            Log::warning('Google token refresh failed', [
                'status' => $response->status(),
                'error' => $response->json('error'),
            ]);

            throw new GmailRequestException($response->status());
        }

        return $response->json();
    }

    private function postToTokenEndpoint(array $parameters): ?Response
    {
        try {
            return Http::asForm()->timeout(15)->post(self::TOKEN_URL, $parameters + [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
            ]);
        } catch (ConnectionException) {
            return null;
        }
    }
}
