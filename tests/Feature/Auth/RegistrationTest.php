<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\RegistrationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesAuthSchema;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use CreatesAuthSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createAuthSchema();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Nadia Putri',
            'username' => 'nadia_putri',
            'email' => 'nadia@example.com',
            'password' => 'super-secret-1',
            'password_confirmation' => 'super-secret-1',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertSee('Create your owner account');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->validPayload());

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'username' => 'nadia_putri',
            'email' => 'nadia@example.com',
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    public function test_registration_requires_all_fields(): void
    {
        $response = $this->post('/register', []);

        $response->assertSessionHasErrors(['full_name', 'username', 'email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidUsernameProvider(): array
    {
        return [
            'too short' => ['abc'],
            'single character' => ['a'],
            'contains space' => ['user name'],
            'contains at sign' => ['user@name'],
            'contains symbol' => ['na$dia'],
            'too long' => [str_repeat('a', 21)],
            'non ascii' => ['ünicode'],
        ];
    }

    #[DataProvider('invalidUsernameProvider')]
    public function test_username_must_match_policy(string $username): void
    {
        $response = $this->post('/register', $this->validPayload(['username' => $username]));

        $response->assertSessionHasErrors('username');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_username_is_normalized_to_lowercase(): void
    {
        $response = $this->post('/register', $this->validPayload(['username' => 'NadiaPutri_99']));

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['username' => 'nadiaputri_99']);
    }

    public function test_username_boundary_lengths_are_accepted(): void
    {
        $this->post('/register', $this->validPayload([
            'username' => 'abcd',
            'email' => 'four@example.com',
        ]))->assertRedirect(route('login'));

        $this->post('/register', $this->validPayload([
            'username' => str_repeat('a', 20),
            'email' => 'twenty@example.com',
        ]))->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 2);
    }

    public function test_username_must_be_unique(): void
    {
        User::factory()->create(['username' => 'taken_user']);

        $response = $this->post('/register', $this->validPayload(['username' => 'taken_user']));

        $response->assertSessionHasErrors('username');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_username_uniqueness_applies_after_normalization(): void
    {
        User::factory()->create(['username' => 'taken_user']);

        $response = $this->post('/register', $this->validPayload(['username' => 'TAKEN_USER']));

        $response->assertSessionHasErrors('username');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'nadia@example.com']);

        $response = $this->post('/register', $this->validPayload());

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_name_and_full_name_are_written_identically(): void
    {
        $this->post('/register', $this->validPayload());

        $user = User::query()->where('email', 'nadia@example.com')->firstOrFail();

        $this->assertSame('Nadia Putri', $user->full_name);
        $this->assertSame($user->full_name, $user->name);
    }

    public function test_role_and_status_are_server_controlled(): void
    {
        $response = $this->post('/register', $this->validPayload([
            'role' => 'admin',
            'status' => 'inactive',
            'deactivation_reason' => 'injected reason',
            'deactivated_at' => '2026-01-01 00:00:00',
        ]));

        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'nadia@example.com',
            'role' => 'owner',
            'status' => 'active',
            'deactivation_reason' => null,
            'deactivated_at' => null,
        ]);
    }

    public function test_password_is_hashed_and_hidden(): void
    {
        $this->post('/register', $this->validPayload());

        $user = User::query()->where('email', 'nadia@example.com')->firstOrFail();

        $this->assertNotSame('super-secret-1', $user->password);
        $this->assertTrue(Hash::check('super-secret-1', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_duplicate_username_race_is_handled_gracefully(): void
    {
        $this->mock(RegistrationService::class, function ($mock): void {
            $mock->shouldReceive('register')
                ->once()
                ->andThrow(new UniqueConstraintViolationException(
                    'sqlite',
                    'insert into "users" ("username") values (?)',
                    ['nadia_putri'],
                    new \RuntimeException('UNIQUE constraint failed: users.username'),
                ));
        });

        $response = $this->post('/register', $this->validPayload());

        $response->assertSessionHasErrors('username');
        $response->assertSessionDoesntHaveErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_duplicate_email_race_is_handled_gracefully(): void
    {
        $this->mock(RegistrationService::class, function ($mock): void {
            $mock->shouldReceive('register')
                ->once()
                ->andThrow(new UniqueConstraintViolationException(
                    'sqlite',
                    'insert into "users" ("email") values (?)',
                    ['nadia@example.com'],
                    new \RuntimeException('UNIQUE constraint failed: users.email'),
                ));
        });

        $response = $this->post('/register', $this->validPayload());

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_authenticated_users_are_redirected_from_register(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/register');

        $response->assertRedirect('/');
    }
}