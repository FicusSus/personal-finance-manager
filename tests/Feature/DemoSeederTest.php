<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    public function test_demo_data_can_be_seeded_repeatedly(): void
    {
        $this->seed(DemoSeeder::class);
        $transactions = User::firstWhere('email', DemoSeeder::EMAIL)->transactions()->count();
        $this->seed(DemoSeeder::class);

        $this->assertGreaterThan(100, $transactions);
        $this->assertDatabaseCount('transactions', $transactions);
        $this->assertDatabaseCount('budgets', 3);
    }
}
