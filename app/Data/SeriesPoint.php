<?php

namespace App\Data;

final readonly class SeriesPoint
{
    /** @param string $period YYYY-MM-DD for daily points, YYYY-MM for monthly points */
    public function __construct(
        public string $period,
        public Totals $totals,
    ) {}
}
