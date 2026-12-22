<?php

namespace App\Data;

use App\Models\Category;

final readonly class CategoryTotal
{
    /** @param Category|null $category Null groups the transactions without a category */
    public function __construct(
        public ?Category $category,
        public int $amountCents,
        public int $transactionCount,
        public float $percentage,
    ) {}
}
