<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\User;

/**
 * Policy ini mengatur akses data follow-up.
 */
class FollowUpPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FollowUp $followUp): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FollowUp $followUp): bool
    {
        return true;
    }

    public function delete(User $user, FollowUp $followUp): bool
    {
        return true;
    }
}
