<?php

namespace Tests\Unit;

use App\Enums\PriorityLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PriorityLevelTest extends TestCase
{
    #[DataProvider('scores')]
    public function test_score_maps_to_level(int $score, PriorityLevel $expected): void
    {
        $this->assertSame($expected, PriorityLevel::fromScore($score));
    }

    public static function scores(): array
    {
        return [
            'top' => [100, PriorityLevel::High],
            'high edge' => [70, PriorityLevel::High],
            'just under high' => [69, PriorityLevel::Medium],
            'medium edge' => [40, PriorityLevel::Medium],
            'just under medium' => [39, PriorityLevel::Low],
            'bottom' => [1, PriorityLevel::Low],
        ];
    }
}
