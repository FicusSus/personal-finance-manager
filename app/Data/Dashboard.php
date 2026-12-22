<?php

namespace App\Data;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

final readonly class Dashboard
{
    /**
     * @param  list<SeriesPoint>  $trend
     * @param  list<CategoryTotal>  $expenseDistribution
     * @param  Collection<int, Transaction>  $recentTransactions
     */
    public function __construct(
        public string $month,
        public Totals $allTime,
        public Totals $totals,
        public Totals $previousTotals,
        public array $trend,
        public array $expenseDistribution,
        public ?BudgetUsage $budget,
        public Collection $recentTransactions,
    ) {}
}
