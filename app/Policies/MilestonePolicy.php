<?php

namespace App\Policies;

use App\Models\Milestone;
use App\Models\User;

/**
 * Policy ini mengatur akses milestone.
 */
class MilestonePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Milestone $milestone): bool
    {
        return true;
    }

    public function delete(User $user, Milestone $milestone): bool
    {
        return true;
    }
}
