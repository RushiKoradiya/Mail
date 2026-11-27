<?php

namespace App\Services\Gmail;

use App\Exceptions\GmailReconnectRequiredException;
use App\Exceptions\GmailRequestException;
use App\Exceptions\MailMindException;
use App\Models\GmailAccount;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GmailClient
{
    private const BASE_URL = 'https://gmail.googleapis.com/gmail/v1/users/me';

    private const TIMEOUT_SECONDS = 20;

    public function __construct(private readonly GmailTokenManager $tokens) {}

    public function profileEmail(string $accessToken): string
    {
        try {
            $response = $this->request($accessToken)->get('/profile');
        } catch (ConnectionException) {
            throw new GmailRequestException(0);
        }

        if ($response->failed() || ! $response->json('emailAddress')) {
            throw new GmailRequestException($response->status());
        }

        return strtolower($response->json('emailAddress'));
    }

    /**
     * @return array{ids: array<int, string>, next_page_token: ?string}
     */
    public function listMessageIds(GmailAccount $account, string $query, ?string $pageToken = null, int $pageSize = 500): array
    {
        $response = $this->send($account, fn (PendingRequest $http) => $http->get('/messages', array_filter([
            'q' => $query,
            'maxResults' => $pageSize,
            'pageToken' => $pageToken,
            'includeSpamTrash' => 'true',
        ])));

        return [
            'ids' => array_column($response->json('messages') ?? [], 'id'),
            'next_page_token' => $response->json('nextPageToken'),
        ];
    }

    /**
     * Messages that fail to load are left out of the result and logged.
     *
     * @param  array<int, string>  $messageIds
     * @return array<string, array<string, mixed>>
     */
    public function getMessages(GmailAccount $account, array $messageIds): array
    {
        $responses = $this->pooled($account, $messageIds, fn (PendingRequest $http, string $messageId) => $http->get("/messages/{$messageId}", ['format' => 'full']));

        $messages = [];

        foreach ($responses as $messageId => $response) {
            if ($response instanceof Response && $response->successful()) {
                $messages[(string) $messageId] = $response->json();

                continue;
            }

            Log::warning('Gmail message fetch failed', [
                'gmail_account_id' => $account->id,
                'status' => $response instanceof Response ? $response->status() : 'connection',
            ]);
        }

        return $messages;
    }

    /**
     * @param  array<int, string>  $messageIds
     * @return array{trashed: array<int, string>, failed: array<int, string>}
     */
    public function trashMessages(GmailAccount $account, array $messageIds): array
    {
        $responses = $this->pooled($account, $messageIds, fn (PendingRequest $http, string $messageId) => $http->post("/messages/{$messageId}/trash"));

        $result = ['trashed' => [], 'failed' => []];

        foreach ($responses as $messageId => $response) {
            // A 404 means it is already gone from Gmail, which is what we wanted.
            $isGone = $response instanceof Response && ($response->successful() || $response->status() === 404);

            $result[$isGone ? 'trashed' : 'failed'][] = (string) $messageId;
        }

        return $result;
    }

    /**
     * @return array{id: string, threadId: string}
     */
    public function sendRawMessage(GmailAccount $account, string $rawMessage, string $threadId): array
    {
        $response = $this->send($account, fn (PendingRequest $http) => $http->post('/messages/send', [
            'raw' => rtrim(strtr(base64_encode($rawMessage), '+/', '-_'), '='),
            'threadId' => $threadId,
        ]));

        return $response->json();
    }

    private function send(GmailAccount $account, Closure $makeRequest): Response
    {
        try {
            $response = $makeRequest($this->request($this->tokens->accessTokenFor($account)));

            if ($response->status() === 401) {
                $response = $makeRequest($this->request($this->tokens->accessTokenFor($account, forceRefresh: true)));
            }
        } catch (ConnectionException) {
            throw new GmailRequestException(0);
        }

        if ($response->status() === 401) {
            $account->markAsNeedingReconnect();

            throw new GmailReconnectRequiredException;
        }

        if ($response->failed()) {
            Log::warning('Gmail request failed', [
                'gmail_account_id' => $account->id,
                'status' => $response->status(),
            ]);

            throw new GmailRequestException($response->status());
        }

        return $response;
    }

    /**
     * Runs one request per message id, a few at a time to stay inside Gmail's per user quota.
     * If auth breaks after some chunks went through, the rest are returned as the exception
     * so callers can still report exactly what succeeded.
     *
     * @param  array<int, string>  $messageIds
     * @return array<string, Response|Throwable>
     */
    private function pooled(GmailAccount $account, array $messageIds, Closure $makeRequest): array
    {
        $accessToken = $this->tokens->accessTokenFor($account);
        $hasRefreshed = false;
        $responses = [];

        foreach (array_chunk($messageIds, max(1, (int) config('mailmind.sync.fetch_concurrency'))) as $chunk) {
            try {
                $chunkResponses = $this->runPool($chunk, $accessToken, $makeRequest);

                $unauthorisedIds = array_keys(array_filter(
                    $chunkResponses,
                    fn ($response) => $response instanceof Response && $response->status() === 401
                ));

                if ($unauthorisedIds !== []) {
                    if ($hasRefreshed) {
                        $account->markAsNeedingReconnect();

                        throw new GmailReconnectRequiredException;
                    }

                    $accessToken = $this->tokens->accessTokenFor($account, forceRefresh: true);
                    $hasRefreshed = true;
                    $chunkResponses = $this->runPool(array_map('strval', $unauthorisedIds), $accessToken, $makeRequest) + $chunkResponses;
                }
            } catch (MailMindException $exception) {
                if ($responses === []) {
                    throw $exception;
                }

                foreach ($messageIds as $messageId) {
                    $responses[$messageId] ??= $exception;
                }

                return $responses;
            }

            $responses += $chunkResponses;
        }

        return $responses;
    }

    /**
     * @param  array<int, string>  $messageIds
     * @return array<string, Response|Throwable>
     */
    private function runPool(array $messageIds, string $accessToken, Closure $makeRequest): array
    {
        return Http::pool(fn (Pool $pool) => array_map(
            fn (string $messageId) => $makeRequest(
                $pool->as($messageId)->baseUrl(self::BASE_URL)->withToken($accessToken)->acceptJson()->timeout(self::TIMEOUT_SECONDS),
                $messageId
            ),
            $messageIds
        ));
    }

    private function request(string $accessToken): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)
            ->withToken($accessToken)
            ->acceptJson()
            ->timeout(self::TIMEOUT_SECONDS);
    }
}
