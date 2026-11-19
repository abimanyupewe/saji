<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\User;

class DiningTablePolicy
{
    public function viewAny(User $user, ?Branch $branch = null): bool
    {
        if (! $user->is_active || ! $user->hasRole('Owner', 'Admin')) {
            return false;
        }

        return $branch === null || $user->canManageBranch($branch);
    }

    public function view(User $user, DiningTable $diningTable): bool
    {
        return $user->canManageBranch($diningTable->branch);
    }

    public function create(User $user, Branch $branch): bool
    {
        return $user->canManageBranch($branch);
    }

    public function update(User $user, DiningTable $diningTable): bool
    {
        return $user->canManageBranch($diningTable->branch);
    }
}
