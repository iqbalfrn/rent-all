<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function deactivate(User $user, User $target): bool
    {
        return $this->manageOwner($user, $target);
    }

    public function activate(User $user, User $target): bool
    {
        return $this->manageOwner($user, $target);
    }

    private function manageOwner(User $user, User $target): bool
    {
        return $user->isAdmin() && $user->isActive() && $target->isOwner();
    }
}
