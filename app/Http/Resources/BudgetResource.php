<?php

namespace App\Http\Resources;

use App\Data\BudgetUsage;
use App\Models\BudgetLimit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property BudgetUsage $resource */
class BudgetResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $budget = $this->resource->budget;

        return [
            'id' => $budget->id,
            'month' => $budget->month->format('Y-m'),
            'alert_threshold' => $budget->alert_threshold,
            'usage' => $this->resource->total->toArray(),
            'limits' => $budget->limits
                ->map(fn (BudgetLimit $limit) => [
                    'category' => CategoryResource::make($limit->category),
                    'usage' => $this->resource->byCategory[$limit->category_id]->toArray(),
                ])
                ->sortByDesc('usage.percentage')
                ->values(),
        ];
    }
}
