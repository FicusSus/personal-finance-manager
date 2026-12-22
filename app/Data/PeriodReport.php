<?php

namespace App\Data;

final readonly class PeriodReport
{
    /**
     * @param  list<SeriesPoint>  $series
     * @param  list<CategoryTotal>  $expenseBreakdown
     * @param  list<CategoryTotal>  $incomeBreakdown
     */
    public function __construct(
        public DateRange $range,
        public Totals $totals,
        public Totals $previousTotals,
        public array $series,
        public array $expenseBreakdown,
        public array $incomeBreakdown,
    ) {}
}
