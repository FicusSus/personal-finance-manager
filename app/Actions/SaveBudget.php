<?php

namespace App\Actions;

use App\Models\Budget;
use Illuminate\Support\Facades\DB;

class SaveBudget
{
    /**
     * Saves a budget together with its category limits. Limits missing from the list are removed.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array{category_id: int, limit_cents: int}>  $limits
     */
    public function handle(Budget $budget, array $attributes, array $limits): Budget
    {
        return DB::transaction(function () use ($budget, $attributes, $limits): Budget {
            $budget->fill($attributes)->save();

            $budget->limits()->whereNotIn('category_id', array_column($limits, 'category_id'))->delete();

            foreach ($limits as $limit) {
                $budget->limits()->updateOrCreate(
                    ['category_id' => $limit['category_id']],
                    ['limit_cents' => $limit['limit_cents']],
                );
            }

            return $budget->load('limits.category');
        });
    }
}
