<?php

namespace App\Data;

use App\Enums\TransactionType;

/** Validated filter values shared by the transaction list, its totals and the CSV export. */
final readonly class TransactionFilters
{
    public function __construct(
        public ?TransactionType $type = null,
        public ?int $categoryId = null,
        public bool $uncategorized = false,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?string $search = null,
    ) {}
}
