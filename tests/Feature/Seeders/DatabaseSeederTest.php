<?php

namespace Tests\Feature\Seeders;

use App\Models\Category;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\Concerns\CreatesOwnerDashboardSchema;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use CreatesOwnerDashboardSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createOwnerDashboardSchema();
    }

    public function test_production_seeding_does_not_create_the_test_account(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->assertExitCode(0);

        $this->assertFalse(User::where('email', 'test@example.com')->exists());
        $this->assertSame(0, User::count());
        $this->assertGreaterThan(0, Category::count());
        $this->assertGreaterThan(0, Region::count());
    }

    public function test_local_seeding_creates_the_test_account(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'test@example.com')->exists());
    }
}
