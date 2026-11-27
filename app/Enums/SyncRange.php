<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum SyncRange: string
{
    case OneMonth = '1m';
    case ThreeMonths = '3m';
    case SixMonths = '6m';
    case TwelveMonths = '12m';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::OneMonth => 'Last month',
            self::ThreeMonths => 'Last 3 months',
            self::SixMonths => 'Last 6 months',
            self::TwelveMonths => 'Last 12 months',
            self::All => 'All mail',
        };
    }

    public function startsAt(): ?CarbonImmutable
    {
        $months = match ($this) {
            self::OneMonth => 1,
            self::ThreeMonths => 3,
            self::SixMonths => 6,
            self::TwelveMonths => 12,
            self::All => null,
        };

        return $months === null ? null : CarbonImmutable::now()->subMonths($months)->startOfDay();
    }
}
