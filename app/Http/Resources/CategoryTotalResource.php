<?php

namespace App\Http\Resources;

use App\Data\CategoryTotal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property CategoryTotal $resource */
class CategoryTotalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'category' => $this->resource->category ? CategoryResource::make($this->resource->category) : null,
            'amount_cents' => $this->resource->amountCents,
            'transaction_count' => $this->resource->transactionCount,
            'percentage' => $this->resource->percentage,
        ];
    }
}
