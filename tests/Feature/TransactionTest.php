<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::factory()->for($this->user)->create();
        $this->actingAs($this->user);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'type' => 'expense',
            'category_id' => $this->category->id,
            'amount_cents' => 1_999,
            'description' => 'Lunch',
            'occurred_on' => '2026-03-15',
            ...$overrides,
        ];
    }

    public function test_user_can_create_an_expense(): void
    {
        $this->postJson('/api/v1/transactions', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.amount_cents', 1_999)
            ->assertJsonPath('data.occurred_on', '2026-03-15')
            ->assertJsonPath('data.category.id', $this->category->id);

        $this->assertDatabaseHas('transactions', ['user_id' => $this->user->id, 'description' => 'Lunch', 'type' => 'expense']);
    }

    public function test_user_can_create_income_without_a_category(): void
    {
        $this->postJson('/api/v1/transactions', $this->payload(['type' => 'income', 'category_id' => null]))
            ->assertCreated()
            ->assertJsonPath('data.type', 'income')
            ->assertJsonPath('data.category', null);
    }

    public function test_user_can_update_and_delete_a_transaction(): void
    {
        $transaction = Transaction::factory()->inCategory($this->category)->create();
        $url = "/api/v1/transactions/{$transaction->id}";

        $this->putJson($url, $this->payload(['amount_cents' => 500]))->assertOk()->assertJsonPath('data.amount_cents', 500);
        $this->getJson($url)->assertOk()->assertJsonPath('data.description', 'Lunch');
        $this->deleteJson($url)->assertNoContent();

        $this->assertModelMissing($transaction);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidPayloads(): array
    {
        return [
            'unknown type' => [['type' => 'transfer'], 'type'],
            'type is not a string' => [['type' => ['expense']], 'type'],
            'zero amount' => [['amount_cents' => 0], 'amount_cents'],
            'fractional cents' => [['amount_cents' => 10.5], 'amount_cents'],
            'amount above the maximum' => [['amount_cents' => 100_000_000_000], 'amount_cents'],
            'non-numeric category' => [['category_id' => 'food'], 'category_id'],
            'type that does not match the category' => [['type' => 'income'], 'category_id'],
            'malformed date' => [['occurred_on' => '15.03.2026'], 'occurred_on'],
            'future date' => [['occurred_on' => '2999-01-01'], 'occurred_on'],
            'long description' => [['description' => 'LONG'], 'description'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_data_is_rejected(array $overrides, string $field): void
    {
        if (($overrides['description'] ?? null) === 'LONG') {
            $overrides['description'] = str_repeat('a', 256);
        }

        $this->postJson('/api/v1/transactions', $this->payload($overrides))->assertJsonValidationErrors($field);

        $this->assertDatabaseEmpty('transactions');
    }

    public function test_list_is_paginated_newest_first_with_totals_for_every_page(): void
    {
        foreach (range(1, 12) as $day) {
            Transaction::factory()->inCategory($this->category)->create([
                'occurred_on' => sprintf('2026-03-%02d', $day),
                'amount_cents' => 100,
            ]);
        }

        $this->getJson('/api/v1/transactions?per_page=5&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.occurred_on', '2026-03-07')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.totals.expense_cents', 1_200);
    }

    public function test_list_can_be_filtered(): void
    {
        $salary = Category::factory()->income()->for($this->user)->create();
        $march = Transaction::factory()->inCategory($this->category)->create(['occurred_on' => '2026-03-31', 'description' => '100% cotton shirt']);
        $april = Transaction::factory()->inCategory($salary)->create(['occurred_on' => '2026-04-01', 'description' => 'Salary']);
        $loose = Transaction::factory()->for($this->user)->create(['occurred_on' => '2026-05-01', 'description' => 'Cash']);

        $cases = [
            "category_id={$this->category->id}" => $march,
            'type=income' => $april,
            'date_from=2026-04-01&date_to=2026-04-30' => $april,
            'date_to=2026-03-31' => $march,
            'uncategorized=1' => $loose,
            'search=0%25+COTTON' => $march,
        ];

        foreach ($cases as $query => $expected) {
            $this->assertSame([$expected->id], $this->getJson("/api/v1/transactions?{$query}")->assertOk()->json('data.*.id'), $query);
        }
    }

    public function test_filters_are_validated(): void
    {
        $foreign = Category::factory()->create();

        $this->getJson("/api/v1/transactions?category_id={$foreign->id}&date_from=2026-02-01&date_to=2026-01-01&per_page=1000")
            ->assertJsonValidationErrors(['category_id', 'date_to', 'per_page']);
    }

    public function test_database_itself_rejects_a_category_of_another_user(): void
    {
        $foreign = Category::factory()->create();

        $this->expectException(QueryException::class);

        Transaction::factory()->for($this->user)->create(['category_id' => $foreign->id]);
    }
}
