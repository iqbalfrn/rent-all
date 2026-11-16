<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingModerationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function view(User $user, Listing $listing): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function suspend(User $user, Listing $listing): bool
    {
        return $user->isAdmin() && $user->isActive()
            && in_array($listing->status, config('listing_moderation.suspendable_statuses'), true);
    }

    public function restore(User $user, Listing $listing): bool
    {
        return $user->isAdmin() && $user->isActive() && $listing->status === 'suspended';
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $user->isAdmin() && $user->isActive();
    }
}
