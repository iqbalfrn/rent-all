<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesAuthSchema;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use CreatesAuthSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createAuthSchema();
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertOk();
        $response->assertSee('Forgot your password?');
    }

    public function test_reset_link_is_sent_to_existing_user(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHas('success');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_response_does_not_reveal_email_existence(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);
        $knownEmailMessage = session('success');

        $this->post('/forgot-password', ['email' => 'nobody@example.com']);
        $unknownEmailMessage = session('success');

        $this->assertSame($knownEmailMessage, $unknownEmailMessage);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_reset_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->get('/reset-password/'.$token.'?email='.urlencode($user->email));

        $response->assertOk();
        $response->assertSee($user->email);
        $response->assertSee('Choose a new password');
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
        $this->assertGuest();

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('brand-new-secret-2', $fresh->password));
        $this->assertFalse(Hash::check('password', $fresh->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_old_password_cannot_login_after_reset(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_password_reset_revokes_existing_sessions(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        DB::table('sessions')->insert([
            ['id' => Str::random(40), 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()],
            ['id' => Str::random(40), 'user_id' => $user->id, 'payload' => 'y', 'last_activity' => time()],
            ['id' => Str::random(40), 'user_id' => $otherUser->id, 'payload' => 'z', 'last_activity' => time()],
        ]);

        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $otherUser->id]);
    }

    public function test_password_reset_clears_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => Str::random(60)]);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_password_reset_rejects_expired_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create();
        Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_rejects_mismatched_email(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $otherUser->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'brand-new-secret-2',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertTrue(Hash::check('password', $otherUser->fresh()->password));
    }

    public function test_password_reset_requires_minimum_length(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_requires_confirmation(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brand-new-secret-2',
            'password_confirmation' => 'different-secret-3',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}