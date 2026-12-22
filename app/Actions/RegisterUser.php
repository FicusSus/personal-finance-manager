<?php

namespace App\Actions;

use App\Enums\TransactionType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    private const array DEFAULT_CATEGORIES = [
        ['name' => 'Salary', 'type' => TransactionType::Income, 'color' => '#008a17', 'icon' => 'briefcase'],
        ['name' => 'Freelance', 'type' => TransactionType::Income, 'color' => '#257de0', 'icon' => 'laptop'],
        ['name' => 'Other income', 'type' => TransactionType::Income, 'color' => '#00b894', 'icon' => 'coins'],
        ['name' => 'Housing', 'type' => TransactionType::Expense, 'color' => '#257de0', 'icon' => 'house'],
        ['name' => 'Groceries', 'type' => TransactionType::Expense, 'color' => '#f47230', 'icon' => 'shopping-cart'],
        ['name' => 'Transport', 'type' => TransactionType::Expense, 'color' => '#00b894', 'icon' => 'car'],
        ['name' => 'Dining out', 'type' => TransactionType::Expense, 'color' => '#f2a600', 'icon' => 'utensils'],
        ['name' => 'Entertainment', 'type' => TransactionType::Expense, 'color' => '#ee7fac', 'icon' => 'clapperboard'],
        ['name' => 'Health', 'type' => TransactionType::Expense, 'color' => '#008a17', 'icon' => 'heart-pulse'],
        ['name' => 'Shopping', 'type' => TransactionType::Expense, 'color' => '#6a4ce2', 'icon' => 'shopping-bag'],
        ['name' => 'Utilities', 'type' => TransactionType::Expense, 'color' => '#ec4647', 'icon' => 'zap'],
    ];

    /** @param array{name: string, email: string, password: string, currency: string} $attributes */
    public function handle(array $attributes): User
    {
        return DB::transaction(function () use ($attributes): User {
            $user = User::create($attributes);
            $user->categories()->createMany(self::DEFAULT_CATEGORIES);

            return $user;
        });
    }
}
