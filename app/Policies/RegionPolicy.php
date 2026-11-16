<?php

namespace App\Policies;

use App\Models\Region;
use App\Models\User;

class RegionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function view(User $user, Region $region): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function update(User $user, Region $region): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function activate(User $user, Region $region): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function deactivate(User $user, Region $region): bool
    {
        return $user->isAdmin() && $user->isActive();
    }
}
