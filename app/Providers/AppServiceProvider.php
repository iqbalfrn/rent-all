<?php

namespace App\Providers;

use App\Policies\ListingModerationPolicy;
use App\Policies\RentalRecordManagementPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin listing moderation abilities are registered explicitly so they
        // coexist with the owner ListingPolicy resolved by model auto-discovery.
        Gate::define('listings.viewAny', [ListingModerationPolicy::class, 'viewAny']);
        Gate::define('listings.view', [ListingModerationPolicy::class, 'view']);
        Gate::define('listings.suspend', [ListingModerationPolicy::class, 'suspend']);
        Gate::define('listings.restore', [ListingModerationPolicy::class, 'restore']);
        Gate::define('listings.delete', [ListingModerationPolicy::class, 'delete']);

        // Admin rental record inspection abilities are registered explicitly so
        // they coexist with the owner RentalRecordPolicy resolved by auto-discovery.
        Gate::define('rentals.viewAny', [RentalRecordManagementPolicy::class, 'viewAny']);
        Gate::define('rentals.view', [RentalRecordManagementPolicy::class, 'view']);
    }
}
