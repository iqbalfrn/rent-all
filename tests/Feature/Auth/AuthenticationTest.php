<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\Concerns\CreatesOwnerListingSchema;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesOwnerListingSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerListingSchema();
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Log in');
    }

    public function test_users_can_login_with_email_and_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('owner.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_redirects_to_the_public_home(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(trans('auth.failed'), session('errors')->first('email'));
    }

    public function test_inactive_accounts_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(trans('auth.failed'), session('errors')->first('email'));
    }

    public function test_login_errors_do_not_reveal_email_existence(): void
    {
        $user = User::factory()->create();

        $existingResponse = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
        $existingResponse->assertSessionHasErrors('email');
        $existingEmailError = session('errors')->first('email');

        $unknownResponse = $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ]);
        $unknownResponse->assertSessionHasErrors('email');
        $unknownEmailError = session('errors')->first('email');

        $this->assertSame($existingEmailError, $unknownEmailError);
    }

    public function test_session_id_is_regenerated_after_login(): void
    {
        $user = User::factory()->create();

        $this->get('/login');
        $originalSessionId = session()->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertNotSame($originalSessionId, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_sets_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_me_keeps_token_empty(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_data(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['marker' => 'sensitive']);

        $this->post('/logout');

        $this->assertFalse(session()->has('marker'));
        $this->assertGuest();
    }

    public function test_logout_regenerates_csrf_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/');
        $originalToken = csrf_token();

        $this->post('/logout');

        $this->assertNotSame($originalToken, csrf_token());
    }

    public function test_logout_requires_authentication(): void
    {
        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_from_login(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/');
    }
}
