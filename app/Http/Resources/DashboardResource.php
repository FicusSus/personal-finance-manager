<?php

namespace App\Http\Resources;

use App\Data\Dashboard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Dashboard $resource */
class DashboardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'month' => $this->resource->month,
            'all_time' => $this->resource->allTime->toArray(),
            'totals' => $this->resource->totals->toArray(),
            'previous_totals' => $this->resource->previousTotals->toArray(),
            'trend' => SeriesPointResource::collection($this->resource->trend),
            'expense_distribution' => CategoryTotalResource::collection($this->resource->expenseDistribution),
            'budget' => $this->resource->budget ? BudgetResource::make($this->resource->budget) : null,
            'recent_transactions' => TransactionResource::collection($this->resource->recentTransactions),
        ];
    }
}
