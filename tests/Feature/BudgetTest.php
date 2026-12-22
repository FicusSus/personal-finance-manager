<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    private User $user;

    private Category $food;

    private Category $travel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->food = Category::factory()->for($this->user)->create(['name' => 'Food']);
        $this->travel = Category::factory()->for($this->user)->create(['name' => 'Travel']);
        $this->actingAs($this->user);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'month' => '2026-02',
            'limit_cents' => 100_000,
            'alert_threshold' => 80,
            'limits' => [
                ['category_id' => $this->food->id, 'limit_cents' => 40_000],
                ['category_id' => $this->travel->id, 'limit_cents' => 20_000],
            ],
            ...$overrides,
        ];
    }

    private function spend(?Category $category, int $cents, string $date): void
    {
        $factory = $category
            ? Transaction::factory()->inCategory($category)
            : Transaction::factory()->for($this->user);

        $factory->create(['amount_cents' => $cents, 'occurred_on' => $date]);
    }

    public function test_usage_counts_only_expenses_of_the_budgeted_month(): void
    {
        $this->spend($this->food, 30_000, '2026-02-01');
        $this->spend($this->food, 5_000, '2026-02-28');
        $this->spend($this->travel, 20_001, '2026-02-10');
        $this->spend(null, 1_000, '2026-02-10');
        $this->spend($this->food, 99_999, '2026-01-31');
        $this->spend($this->food, 99_999, '2026-03-01');
        Transaction::factory()->for($this->user)->income()->create(['amount_cents' => 500_000, 'occurred_on' => '2026-02-05']);

        $response = $this->postJson('/api/v1/budgets', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.month', '2026-02')
            ->assertJsonPath('data.usage.spent_cents', 56_001)
            ->assertJsonPath('data.usage.remaining_cents', 43_999)
            ->assertJsonPath('data.usage.status', 'on_track');

        $limits = collect($response->json('data.limits'))->keyBy('category.name');

        $this->assertSame(35_000, $limits['Food']['usage']['spent_cents']);
        $this->assertSame(87.5, $limits['Food']['usage']['percentage']);
        $this->assertSame('warning', $limits['Food']['usage']['status']);
        $this->assertSame('exceeded', $limits['Travel']['usage']['status']);
        $this->assertSame(-1, $limits['Travel']['usage']['remaining_cents']);
    }

    public function test_warning_threshold_is_configurable(): void
    {
        $this->spend($this->food, 50_000, '2026-02-01');

        $this->postJson('/api/v1/budgets', $this->payload(['alert_threshold' => 50, 'limits' => []]))
            ->assertCreated()
            ->assertJsonPath('data.usage.status', 'warning');
    }

    public function test_updating_replaces_category_limits(): void
    {
        $id = $this->postJson('/api/v1/budgets', $this->payload())->json('data.id');

        $this->putJson("/api/v1/budgets/{$id}", [
            'limit_cents' => 50_000,
            'alert_threshold' => 90,
            'limits' => [['category_id' => $this->food->id, 'limit_cents' => 10_000]],
        ])
            ->assertOk()
            ->assertJsonPath('data.month', '2026-02')
            ->assertJsonPath('data.usage.limit_cents', 50_000)
            ->assertJsonCount(1, 'data.limits')
            ->assertJsonPath('data.limits.0.usage.limit_cents', 10_000);
    }

    public function test_only_one_budget_per_month_is_allowed(): void
    {
        Budget::factory()->for($this->user)->create(['month' => '2026-02-01']);

        $this->postJson('/api/v1/budgets', $this->payload())->assertJsonValidationErrors('month');
    }

    public function test_invalid_budgets_are_rejected(): void
    {
        $income = Category::factory()->income()->for($this->user)->create();
        $limit = fn (Category $category, int $cents) => ['category_id' => $category->id, 'limit_cents' => $cents];

        foreach ([
            'month' => ['month' => '2026-13'],
            'limit_cents' => ['limit_cents' => 0],
            'alert_threshold' => ['alert_threshold' => 101],
            'limits' => ['limits' => [$limit($this->food, 60_000), $limit($this->travel, 60_000)]],
            'limits.0.category_id' => ['limits' => [$limit($income, 1_000)]],
            'limits.1.category_id' => ['limits' => [$limit($this->food, 1_000), $limit($this->food, 1_000)]],
        ] as $field => $overrides) {
            $this->postJson('/api/v1/budgets', $this->payload($overrides))->assertJsonValidationErrors($field);
        }

        $this->assertDatabaseEmpty('budgets');
    }

    public function test_deleting_a_budget_keeps_transactions(): void
    {
        $this->spend($this->food, 1_000, '2026-02-01');
        $id = $this->postJson('/api/v1/budgets', $this->payload())->json('data.id');

        $this->deleteJson("/api/v1/budgets/{$id}")->assertNoContent();

        $this->assertDatabaseEmpty('budgets');
        $this->assertDatabaseEmpty('budget_limits');
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_query_count_does_not_grow_with_the_number_of_budgets(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/v1/budgets')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->postJson('/api/v1/budgets', $this->payload())->assertCreated();
        $withOne = $count();

        foreach (['2026-03', '2026-04', '2026-05'] as $month) {
            $this->postJson('/api/v1/budgets', $this->payload(['month' => $month]))->assertCreated();
        }

        $this->assertSame($withOne, $count());
    }
}
