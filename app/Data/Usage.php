<?php

namespace App\Data;

use App\Enums\BudgetStatus;

/** How much of a spending limit has been used. */
final readonly class Usage
{
    public BudgetStatus $status;

    public function __construct(
        public int $limitCents,
        public int $spentCents,
        int $alertThreshold,
    ) {
        $this->status = BudgetStatus::for($spentCents, $limitCents, $alertThreshold);
    }

    public function remainingCents(): int
    {
        return $this->limitCents - $this->spentCents;
    }

    public function percentage(): float
    {
        return round($this->spentCents / $this->limitCents * 100, 1);
    }

    /** @return array{limit_cents: int, spent_cents: int, remaining_cents: int, percentage: float, status: string} */
    public function toArray(): array
    {
        return [
            'limit_cents' => $this->limitCents,
            'spent_cents' => $this->spentCents,
            'remaining_cents' => $this->remainingCents(),
            'percentage' => $this->percentage(),
            'status' => $this->status->value,
        ];
    }
}
