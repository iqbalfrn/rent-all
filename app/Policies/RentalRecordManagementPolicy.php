<?php

namespace App\Policies;

use App\Models\RentalRecord;
use App\Models\User;

class RentalRecordManagementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function view(User $user, RentalRecord $rentalRecord): bool
    {
        return $user->isAdmin() && $user->isActive();
    }
}
