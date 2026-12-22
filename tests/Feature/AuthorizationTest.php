<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    private User $owner;

    private Category $category;

    private Transaction $transaction;

    private Budget $budget;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->category = Category::factory()->for($this->owner)->create();
        $this->transaction = Transaction::factory()->inCategory($this->category)->create();
        $this->budget = Budget::factory()->for($this->owner)->create();

        $this->actingAs(User::factory()->create());
    }

    public function test_records_of_another_user_look_like_they_do_not_exist(): void
    {
        foreach ([
            "categories/{$this->category->id}",
            "transactions/{$this->transaction->id}",
            "budgets/{$this->budget->id}",
        ] as $path) {
            $this->getJson("/api/v1/{$path}")->assertNotFound();
            $this->putJson("/api/v1/{$path}", [])->assertNotFound();
            $this->deleteJson("/api/v1/{$path}")->assertNotFound();
        }

        $this->assertModelExists($this->category);
        $this->assertModelExists($this->transaction);
        $this->assertModelExists($this->budget);
    }

    public function test_lists_and_reports_never_include_other_users_data(): void
    {
        $this->getJson('/api/v1/transactions')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.totals.expense_cents', 0);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/budgets')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.all_time.expense_cents', 0)
            ->assertJsonPath('data.budget', null)
            ->assertJsonCount(0, 'data.recent_transactions');
        $this->getJson('/api/v1/reports/monthly')->assertOk()->assertJsonPath('data.totals.expense_cents', 0);
        $this->assertStringNotContainsString(
            (string) $this->transaction->description,
            $this->get('/api/v1/transactions/export')->streamedContent(),
        );
    }

    public function test_a_category_of_another_user_cannot_be_used(): void
    {
        $this->postJson('/api/v1/transactions', [
            'type' => 'expense',
            'category_id' => $this->category->id,
            'amount_cents' => 100,
            'occurred_on' => '2026-01-01',
        ])->assertJsonValidationErrors('category_id');

        $this->postJson('/api/v1/budgets', [
            'month' => '2026-01',
            'limit_cents' => 1_000,
            'alert_threshold' => 80,
            'limits' => [['category_id' => $this->category->id, 'limit_cents' => 500]],
        ])->assertJsonValidationErrors('limits.0.category_id');
    }

    public function test_ownership_cannot_be_changed_through_the_payload(): void
    {
        $this->postJson('/api/v1/categories', [
            'type' => 'expense', 'name' => 'Mine', 'color' => '#112233', 'icon' => 'tag', 'user_id' => $this->owner->id,
        ])->assertCreated();

        $this->assertDatabaseMissing('categories', ['name' => 'Mine', 'user_id' => $this->owner->id]);
    }
}
