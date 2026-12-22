<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'type' => TransactionType::Expense,
            'amount_cents' => fake()->numberBetween(100, 50_000),
            'description' => fake()->sentence(3),
            'occurred_on' => now()->toDateString(),
        ];
    }

    public function income(): static
    {
        return $this->state(['type' => TransactionType::Income]);
    }

    /** Uses the category together with its owner and type, which must always agree. */
    public function inCategory(Category $category): static
    {
        return $this->state([
            'category_id' => $category->id,
            'user_id' => $category->user_id,
            'type' => $category->type,
        ]);
    }
}
