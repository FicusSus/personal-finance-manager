<?php

namespace App\Data;

final readonly class Totals
{
    public function __construct(
        public int $incomeCents = 0,
        public int $expenseCents = 0,
    ) {}

    public function netCents(): int
    {
        return $this->incomeCents - $this->expenseCents;
    }

    /** @return array{income_cents: int, expense_cents: int, net_cents: int} */
    public function toArray(): array
    {
        return [
            'income_cents' => $this->incomeCents,
            'expense_cents' => $this->expenseCents,
            'net_cents' => $this->netCents(),
        ];
    }
}
