<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true),
            'type' => TransactionType::Expense,
            'color' => '#257de0',
            'icon' => 'tag',
        ];
    }

    public function income(): static
    {
        return $this->state(['type' => TransactionType::Income]);
    }
}
