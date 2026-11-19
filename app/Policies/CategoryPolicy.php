<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user, ?Branch $branch = null): bool
    {
        if (! $user->is_active || ! $user->hasRole('Owner', 'Admin')) {
            return false;
        }

        return $branch === null || $user->canManageBranch($branch);
    }

    public function view(User $user, Category $category): bool
    {
        return $user->canManageBranch($category->branch);
    }

    public function create(User $user, Branch $branch): bool
    {
        return $user->canManageBranch($branch);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->canManageBranch($category->branch);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->canManageBranch($category->branch);
    }
}
