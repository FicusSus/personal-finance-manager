<?php

namespace App\Http\Resources;

use App\Data\PeriodReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property PeriodReport $resource */
class ReportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$from, $to] = $this->resource->range->toDates();

        return [
            'date_from' => $from,
            'date_to' => $to,
            'totals' => $this->resource->totals->toArray(),
            'previous_totals' => $this->resource->previousTotals->toArray(),
            'series' => SeriesPointResource::collection($this->resource->series),
            'expense_breakdown' => CategoryTotalResource::collection($this->resource->expenseBreakdown),
            'income_breakdown' => CategoryTotalResource::collection($this->resource->incomeBreakdown),
        ];
    }
}
