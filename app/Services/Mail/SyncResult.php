<?php

namespace App\Services\Mail;

final readonly class SyncResult
{
    public function __construct(
        public int $storedCount,
        public int $failedCount,
        public bool $hasMore,
        public int $analysedCount = 0,
        public bool $aiRateLimited = false,
    ) {}

    public function message(): string
    {
        $parts = [$this->storedCount === 0 ? 'No new mail.' : "Synced {$this->storedCount} new ".($this->storedCount === 1 ? 'mail.' : 'mails.')];

        if ($this->failedCount > 0) {
            $parts[] = "{$this->failedCount} could not be loaded.";
        }

        if ($this->analysedCount > 0) {
            $parts[] = "AI summarised {$this->analysedCount}.";
        }

        if ($this->aiRateLimited) {
            $parts[] = 'The AI provider is rate limiting, the rest will be summarised on the next sync.';
        }

        if ($this->hasMore) {
            $parts[] = 'More mail is left in this range, click Sync again to continue.';
        }

        return implode(' ', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'message' => $this->message(),
            'stored' => $this->storedCount,
            'failed' => $this->failedCount,
            'analysed' => $this->analysedCount,
            'has_more' => $this->hasMore,
        ];
    }
}
