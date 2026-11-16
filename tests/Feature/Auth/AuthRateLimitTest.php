<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesAuthSchema;
use Tests\TestCase;

class AuthRateLimitTest extends TestCase
{
    use CreatesAuthSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createAuthSchema();
        Notification::fake();
    }

    public function test_registration_is_throttled_after_six_attempts_per_minute(): void
    {
        $this->assertThrottledAfterSixAttempts('/register', ['email' => 'not-an-email']);
    }

    public function test_forgot_password_is_throttled_after_six_attempts_per_minute(): void
    {
        $this->assertThrottledAfterSixAttempts('/forgot-password', ['email' => 'someone@example.com']);
    }

    public function test_reset_password_is_throttled_after_six_attempts_per_minute(): void
    {
        $this->assertThrottledAfterSixAttempts('/reset-password', [
            'token' => 'invalid-token',
            'email' => 'someone@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);
    }

    private function assertThrottledAfterSixAttempts(string $uri, array $payload): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->assertNotSame(429, $this->post($uri, $payload)->getStatusCode(), "Attempt {$attempt} was throttled too early.");
        }

        $this->post($uri, $payload)->assertStatus(429);
    }
}
