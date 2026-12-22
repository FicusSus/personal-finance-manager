<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_user_can_create_update_and_delete_a_category(): void
    {
        $id = $this->postJson('/api/v1/categories', ['type' => 'expense', 'name' => 'Pets', 'color' => '#aabbcc', 'icon' => 'paw-print'])
            ->assertCreated()
            ->assertJsonPath('data.transactions_count', 0)
            ->json('data.id');

        $this->putJson("/api/v1/categories/{$id}", ['name' => 'Dogs', 'color' => '#000000', 'icon' => 'bone'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Dogs')
            ->assertJsonPath('data.type', 'expense');

        $this->deleteJson("/api/v1/categories/{$id}")->assertNoContent();
        $this->assertDatabaseMissing('categories', ['id' => $id]);
    }

    public function test_names_are_unique_within_a_type_regardless_of_case(): void
    {
        Category::factory()->for($this->user)->create(['name' => 'Gifts']);
        $payload = ['name' => 'GIFTS', 'color' => '#aabbcc', 'icon' => 'gift'];

        $this->postJson('/api/v1/categories', ['type' => 'expense', ...$payload])->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/categories', ['type' => 'income', ...$payload])->assertCreated();
    }

    public function test_a_category_can_keep_its_own_name_but_not_change_type(): void
    {
        $category = Category::factory()->for($this->user)->create(['name' => 'Gifts']);
        $payload = ['name' => 'Gifts', 'color' => '#aabbcc', 'icon' => 'gift'];

        $this->putJson("/api/v1/categories/{$category->id}", $payload)->assertOk();
        $this->putJson("/api/v1/categories/{$category->id}", ['type' => 'income', ...$payload])->assertJsonValidationErrors('type');
    }

    public function test_color_and_icon_formats_are_validated(): void
    {
        $this->postJson('/api/v1/categories', ['type' => 'expense', 'name' => 'Bad', 'color' => 'red', 'icon' => '<svg>'])
            ->assertJsonValidationErrors(['color', 'icon']);
    }

    public function test_deleting_a_category_keeps_its_transactions(): void
    {
        $category = Category::factory()->for($this->user)->create();
        $transaction = Transaction::factory()->inCategory($category)->create();

        $this->deleteJson("/api/v1/categories/{$category->id}")->assertNoContent();

        $this->assertNull($transaction->fresh()->category_id);
        $this->assertSame($this->user->id, $transaction->fresh()->user_id);
    }
}
