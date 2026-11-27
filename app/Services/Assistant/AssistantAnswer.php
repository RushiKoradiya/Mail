<?php

namespace App\Services\Assistant;

use App\Models\Email;
use Illuminate\Support\Collection;

final readonly class AssistantAnswer
{
    /**
     * @param  Collection<int, Email>  $emails
     */
    public function __construct(
        public string $answer,
        public Collection $emails,
        public bool $usedAi,
    ) {}
}
