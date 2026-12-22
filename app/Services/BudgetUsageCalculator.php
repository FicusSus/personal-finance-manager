<?php

namespace App\Services;

use App\Data\BudgetUsage;
use App\Data\Usage;
use App\Enums\TransactionType;
use App\Models\Budget;
use App\Models\BudgetLimit;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

class BudgetUsageCalculator
{
    public function calculate(Budget $budget): BudgetUsage
    {
        return $this->calculateMany(new Collection([$budget]))[0];
    }

    /**
     * Calculates usage for several budgets with a single aggregate query.
     *
     * @param  Collection<int, Budget>  $budgets
     * @return list<BudgetUsage>
     */
    public function calculateMany(Collection $budgets): array
    {
        if ($budgets->isEmpty()) {
            return [];
        }

        $budgets->loadMissing('limits.category');
        $spending = $this->spendingByMonthAndCategory($budgets);

        return array_values($budgets->map(function (Budget $budget) use ($spending): BudgetUsage {
            $spent = $spending[$budget->user_id][$budget->month->toDateString()] ?? [];

            return new BudgetUsage(
                budget: $budget,
                total: new Usage($budget->limit_cents, array_sum($spent), $budget->alert_threshold),
                byCategory: $budget->limits->mapWithKeys(fn (BudgetLimit $limit) => [
                    $limit->category_id => new Usage(
                        $limit->limit_cents,
                        $spent[$limit->category_id] ?? 0,
                        $budget->alert_threshold,
                    ),
                ])->all(),
            );
        })->all());
    }

    /**
     * @param  Collection<int, Budget>  $budgets
     * @return array<int, array<string, array<int, int>>> user id => month => category id (0 when missing) => cents
     */
    private function spendingByMonthAndCategory(Collection $budgets): array
    {
        $rows = Transaction::query()
            ->toBase()
            ->where('type', TransactionType::Expense->value)
            ->whereIn('user_id', $budgets->pluck('user_id')->unique())
            ->where(function ($query) use ($budgets): void {
                foreach ($budgets as $budget) {
                    $query->orWhereBetween('occurred_on', [
                        $budget->month->toDateString(),
                        $budget->month->endOfMonth()->toDateString(),
                    ]);
                }
            })
            ->selectRaw("user_id, date_trunc('month', occurred_on)::date AS month, category_id, SUM(amount_cents)::bigint AS spent")
            ->groupByRaw('1, 2, 3')
            ->get();

        $spending = [];

        foreach ($rows as $row) {
            $spending[(int) $row->user_id][(string) $row->month][(int) $row->category_id] = (int) $row->spent;
        }

        return $spending;
    }
}
