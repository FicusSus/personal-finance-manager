<?php

namespace App\Data;

use App\Models\Budget;

final readonly class BudgetUsage
{
    /** @param array<int, Usage> $byCategory Usage of each category limit, keyed by category id */
    public function __construct(
        public Budget $budget,
        public Usage $total,
        public array $byCategory,
    ) {}
}
