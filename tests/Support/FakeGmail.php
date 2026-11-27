<?php

namespace Tests\Support;

use Carbon\Carbon;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * A small in-memory Gmail. Messages are kept newest first, like the real listing.
 */
class FakeGmail
{
    /** @var array<string, array<string, mixed>> */
    public array $messages = [];

    /** @var array<int, string> */
    public array $failingMessageIds = [];

    /** @var array<int, string> */
    public array $trashedIds = [];

    /** @var array<int, array<string, mixed>> */
    public array $sentMessages = [];

    /** @var array<int, string> */
    public array $listQueries = [];

    public bool $refreshTokenRevoked = false;

    public bool $rejectAccessToken = false;

    public int $refreshCalls = 0;

    /** Once this many messages are trashed, the token and refresh token stop working. */
    public ?int $revokeAfterTrashing = null;

    public string $profileEmail = 'owner@gmail.com';

    public static function install(): self
    {
        $fake = new self;

        Http::fake(fn (Request $request) => $fake->handle($request));

        return $fake;
    }

    public function addMessage(string $id, array $overrides = []): self
    {
        $this->messages[$id] = GmailFixtures::message($id, $overrides);

        return $this;
    }

    public function handle(Request $request)
    {
        $url = parse_url($request->url());
        $path = $url['path'] ?? '';
        parse_str($url['query'] ?? '', $query);

        $host = $url['host'] ?? '';

        if ($host === 'oauth2.googleapis.com') {
            return $this->handleToken($request);
        }

        // Anything else falls through to the other fakes registered in the test.
        if ($host !== 'gmail.googleapis.com') {
            return null;
        }

        if ($this->rejectAccessToken) {
            return Http::response(['error' => ['code' => 401]], 401);
        }

        $prefix = '/gmail/v1/users/me';

        if ($path === "{$prefix}/profile") {
            return Http::response(['emailAddress' => $this->profileEmail]);
        }

        if ($path === "{$prefix}/messages" && $request->method() === 'GET') {
            return $this->handleList($query);
        }

        if ($path === "{$prefix}/messages/send") {
            $this->sentMessages[] = $request->data();

            return Http::response(['id' => 'sent-'.count($this->sentMessages), 'threadId' => $request->data()['threadId'] ?? null]);
        }

        if (preg_match("#^{$prefix}/messages/([^/]+)/trash$#", $path, $matches)) {
            return $this->handleTrash($matches[1]);
        }

        if (preg_match("#^{$prefix}/messages/([^/]+)$#", $path, $matches)) {
            if (in_array($matches[1], $this->failingMessageIds, true)) {
                return Http::response(['error' => 'backend'], 500);
            }

            return isset($this->messages[$matches[1]])
                ? Http::response($this->messages[$matches[1]])
                : Http::response(['error' => 'not found'], 404);
        }

        return Http::response(['error' => 'unexpected fake gmail call '.$path], 500);
    }

    private function handleToken(Request $request)
    {
        $this->refreshCalls++;

        if ($this->refreshTokenRevoked) {
            return Http::response(['error' => 'invalid_grant', 'error_description' => 'Token has been expired or revoked.'], 400);
        }

        $this->rejectAccessToken = false;

        return Http::response(['access_token' => 'ya29.refreshed-'.$this->refreshCalls, 'expires_in' => 3599, 'token_type' => 'Bearer']);
    }

    private function handleList(array $query)
    {
        $this->listQueries[] = $query['q'] ?? '';

        $pageSize = (int) ($query['maxResults'] ?? 100);
        $offset = (int) ($query['pageToken'] ?? 0);
        $ids = array_keys($this->messages);

        if (preg_match('#before:(\d{4}/\d{2}/\d{2})#', $query['q'] ?? '', $matches)) {
            $beforeMs = Carbon::createFromFormat('Y/m/d', $matches[1])->startOfDay()->getTimestampMs();
            $ids = array_values(array_filter($ids, fn ($id) => (int) $this->messages[$id]['internalDate'] < $beforeMs));
        }
        $pageIds = array_slice($ids, $offset, $pageSize);

        $body = ['messages' => array_map(fn ($id) => ['id' => (string) $id, 'threadId' => (string) $id], $pageIds)];

        if ($offset + $pageSize < count($ids)) {
            $body['nextPageToken'] = (string) ($offset + $pageSize);
        }

        if ($pageIds === []) {
            unset($body['messages']);
        }

        return Http::response($body + ['resultSizeEstimate' => count($ids)]);
    }

    private function handleTrash(string $messageId)
    {
        if (in_array($messageId, $this->failingMessageIds, true)) {
            return Http::response(['error' => 'backend'], 500);
        }

        if ($this->revokeAfterTrashing !== null && count($this->trashedIds) >= $this->revokeAfterTrashing) {
            $this->refreshTokenRevoked = true;

            return Http::response(['error' => ['code' => 401]], 401);
        }

        $this->trashedIds[] = $messageId;

        return Http::response(['id' => $messageId, 'labelIds' => ['TRASH']]);
    }
}
