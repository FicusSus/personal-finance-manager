<?php

namespace App\Http\Resources;

use App\Data\SeriesPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property SeriesPoint $resource */
class SeriesPointResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return ['period' => $this->resource->period, ...$this->resource->totals->toArray()];
    }
}
