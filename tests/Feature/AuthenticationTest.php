<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Ann Smith',
            'email' => 'ann@example.com',
            'password' => 'correct-horse1',
            'password_confirmation' => 'correct-horse1',
            'currency' => 'EUR',
            ...$overrides,
        ];
    }

    public function test_visitor_can_register_and_receives_starter_categories(): void
    {
        $this->postJson('/api/v1/register', $this->registration(['email' => ' Ann@Example.com ']))
            ->assertCreated()
            ->assertJsonPath('data.email', 'ann@example.com')
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonMissingPath('data.password');

        $user = User::firstWhere('email', 'ann@example.com');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('correct-horse1', $user->password));
        $this->assertGreaterThan(0, $user->categories()->count());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidRegistrations(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'invalid email' => [['email' => 'nope'], 'email'],
            'taken email in another case' => [['email' => 'TAKEN@example.com'], 'email'],
            'short password' => [['password' => 'abc1', 'password_confirmation' => 'abc1'], 'password'],
            'password without digits' => [['password' => 'only-letters', 'password_confirmation' => 'only-letters'], 'password'],
            'unconfirmed password' => [['password_confirmation' => 'different1'], 'password'],
            'unsupported currency' => [['currency' => 'XXX'], 'currency'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidRegistrations')]
    public function test_registration_rejects_invalid_data(array $overrides, string $field): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/v1/register', $this->registration($overrides))->assertJsonValidationErrors($field);

        $this->assertGuest();
    }

    public function test_user_can_log_in_and_the_session_id_changes(): void
    {
        $user = User::factory()->create(['email' => 'ann@example.com']);
        $this->startSession();
        $sessionId = $this->app['session']->getId();

        $this->postJson('/api/v1/login', ['email' => 'ANN@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, $this->app['session']->getId());
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create();
        $credentials = ['email' => $user->email, 'password' => 'wrong'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/login', $credentials)->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', $credentials)->assertTooManyRequests();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/v1/logout')->assertNoContent();

        $this->assertGuest();
    }

    /** @return list<array{string}> */
    public static function protectedEndpoints(): array
    {
        return [['user'], ['transactions'], ['transactions/export'], ['categories'], ['budgets'], ['dashboard'], ['reports/monthly'], ['reports/yearly']];
    }

    #[DataProvider('protectedEndpoints')]
    public function test_guests_cannot_reach_protected_endpoints(string $path): void
    {
        $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    }

    public function test_user_can_update_the_profile_and_keep_the_same_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/v1/user', ['name' => 'New Name', 'email' => $user->email, 'currency' => 'PLN'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.currency', 'PLN');
    }

    public function test_changing_the_password_requires_the_current_one(): void
    {
        $user = User::factory()->create();
        $new = ['password' => 'new-password1', 'password_confirmation' => 'new-password1'];

        $this->actingAs($user)
            ->putJson('/api/v1/user/password', ['current_password' => 'wrong', ...$new])
            ->assertJsonValidationErrors('current_password');

        $this->putJson('/api/v1/user/password', ['current_password' => 'password', ...$new])->assertNoContent();

        $this->assertTrue(Hash::check('new-password1', $user->fresh()->password));
    }

    public function test_changing_the_password_ends_other_sessions_but_not_the_current_one(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->getJson('/api/v1/user')->assertOk();
        $otherDevice = $this->app['session']->all();

        $this->putJson('/api/v1/user/password', [
            'current_password' => 'password',
            'password' => 'new-password1',
            'password_confirmation' => 'new-password1',
        ])->assertNoContent();
        $this->getJson('/api/v1/user')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession($otherDevice)->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_unknown_api_paths_return_json_404_while_other_paths_load_the_spa(): void
    {
        $this->getJson('/api/v1/nope')->assertNotFound()->assertJsonStructure(['message']);
        $this->get('/reports')->assertOk()->assertSee('id="app"', escape: false)->assertHeader('X-Frame-Options', 'DENY');
    }
}
