<?php

namespace Tests\Unit;

use App\Data\DateRange;
use PHPUnit\Framework\TestCase;

class DateRangeTest extends TestCase
{
    public function test_month_covers_every_day_including_leap_days(): void
    {
        $this->assertSame(['2028-02-01', '2028-02-29'], DateRange::month('2028-02')->toDates());
    }

    public function test_year_runs_from_january_to_december(): void
    {
        $this->assertSame(['2026-01-01', '2026-12-31'], DateRange::year(2026)->toDates());
    }

    public function test_months_ending_at_crosses_the_year_boundary(): void
    {
        $this->assertSame(['2025-09-01', '2026-02-28'], DateRange::monthsEndingAt('2026-02', 6)->toDates());
    }
}
