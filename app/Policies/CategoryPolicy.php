<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function view(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function activate(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->isActive();
    }

    public function deactivate(User $user, Category $category): bool
    {
        return $user->isAdmin() && $user->isActive();
    }
}
