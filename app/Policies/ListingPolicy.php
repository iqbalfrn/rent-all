<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->isActive();
    }

    public function view(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing);
    }

    public function create(User $user): bool
    {
        return $user->isOwner() && $user->isActive();
    }

    public function update(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing)
            && ! in_array($listing->status, ['archived', 'suspended'], true);
    }

    public function updateAvailability(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing)
            && in_array($listing->status, ['published', 'unavailable'], true);
    }

    public function archive(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing)
            && in_array($listing->status, ['published', 'unavailable'], true);
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $this->owns($user, $listing) && $listing->status !== 'suspended';
    }

    private function owns(User $user, Listing $listing): bool
    {
        return $user->isOwner() && $user->isActive() && $listing->owner_id === $user->id;
    }
}
