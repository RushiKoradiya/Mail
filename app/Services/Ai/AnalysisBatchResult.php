<?php

namespace App\Services\Ai;

final readonly class AnalysisBatchResult
{
    public function __construct(
        public int $analysedCount,
        public bool $wasRateLimited,
    ) {}
}
