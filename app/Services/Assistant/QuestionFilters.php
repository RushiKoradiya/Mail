<?php

namespace App\Services\Assistant;

use App\Enums\MailCategory;
use Carbon\CarbonImmutable;

final readonly class QuestionFilters
{
    /**
     * @param  array<int, string>  $senderTerms
     * @param  array<int, string>  $keywords
     */
    public function __construct(
        public ?CarbonImmutable $receivedFrom = null,
        public ?CarbonImmutable $receivedUntil = null,
        public array $senderTerms = [],
        public array $keywords = [],
        public bool $highPriorityOnly = false,
        public bool $unrepliedOnly = false,
        public ?MailCategory $category = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->receivedFrom === null
            && $this->senderTerms === []
            && $this->keywords === []
            && ! $this->highPriorityOnly
            && ! $this->unrepliedOnly
            && $this->category === null;
    }

    /**
     * Plain description sent to the model so it knows how the list was picked.
     */
    public function describe(): string
    {
        $parts = [];

        if ($this->senderTerms !== []) {
            $parts[] = 'sender matches "'.implode('" or "', $this->senderTerms).'"';
        }

        if ($this->keywords !== []) {
            $parts[] = 'text mentions '.implode(', ', $this->keywords);
        }

        if ($this->receivedFrom !== null) {
            $parts[] = 'received between '.$this->receivedFrom->toDateString().' and '.($this->receivedUntil ?? CarbonImmutable::now())->toDateString();
        }

        if ($this->highPriorityOnly) {
            $parts[] = 'high priority only';
        }

        if ($this->unrepliedOnly) {
            $parts[] = 'not replied yet';
        }

        if ($this->category !== null) {
            $parts[] = 'category '.$this->category->label();
        }

        return $parts === [] ? 'newest mail, no filter' : implode('; ', $parts);
    }
}
