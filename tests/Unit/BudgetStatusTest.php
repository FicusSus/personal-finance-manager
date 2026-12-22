<?php

namespace Tests\Unit;

use App\Data\Usage;
use App\Enums\BudgetStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BudgetStatusTest extends TestCase
{
    /** @return array<string, array{int, BudgetStatus}> */
    public static function spending(): array
    {
        return [
            'nothing spent' => [0, BudgetStatus::OnTrack],
            'just below the threshold' => [7_999, BudgetStatus::OnTrack],
            'exactly at the threshold' => [8_000, BudgetStatus::Warning],
            'exactly at the limit' => [10_000, BudgetStatus::Warning],
            'one cent over the limit' => [10_001, BudgetStatus::Exceeded],
        ];
    }

    #[DataProvider('spending')]
    public function test_status_depends_on_the_share_of_the_limit_spent(int $spent, BudgetStatus $expected): void
    {
        $this->assertSame($expected, BudgetStatus::for($spent, 10_000, 80));
    }

    public function test_usage_reports_remaining_amount_and_percentage(): void
    {
        $usage = new Usage(limitCents: 30_000, spentCents: 40_000, alertThreshold: 80);

        $this->assertSame(-10_000, $usage->remainingCents());
        $this->assertSame(133.3, $usage->percentage());
    }
}
