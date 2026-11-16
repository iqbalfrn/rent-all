<?php

namespace App\Policies;

use App\Models\RentalRecord;
use App\Models\User;

class RentalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner() && $user->isActive();
    }

    public function view(User $user, RentalRecord $rentalRecord): bool
    {
        return $this->owns($user, $rentalRecord);
    }

    public function create(User $user): bool
    {
        return $user->isOwner() && $user->isActive();
    }

    public function update(User $user, RentalRecord $rentalRecord): bool
    {
        return $this->owns($user, $rentalRecord);
    }

    public function updateStatus(User $user, RentalRecord $rentalRecord): bool
    {
        return $this->owns($user, $rentalRecord);
    }

    public function delete(User $user, RentalRecord $rentalRecord): bool
    {
        return $this->owns($user, $rentalRecord);
    }

    private function owns(User $user, RentalRecord $rentalRecord): bool
    {
        return $user->isOwner() && $user->isActive() && $rentalRecord->owner_id === $user->id;
    }
}
