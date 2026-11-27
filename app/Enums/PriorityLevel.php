<?php

namespace App\Enums;

enum PriorityLevel: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public const HIGH_THRESHOLD = 70;

    public const MEDIUM_THRESHOLD = 40;

    public static function fromScore(int $score): self
    {
        return match (true) {
            $score >= self::HIGH_THRESHOLD => self::High,
            $score >= self::MEDIUM_THRESHOLD => self::Medium,
            default => self::Low,
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
