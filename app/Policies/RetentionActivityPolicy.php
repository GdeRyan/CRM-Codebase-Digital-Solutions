<?php

namespace App\Policies;

use App\Models\RetentionActivity;
use App\Models\User;

/**
 * Policy ini mengatur akses data aktivitas retensi.
 */
class RetentionActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RetentionActivity $retentionActivity): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RetentionActivity $retentionActivity): bool
    {
        return true;
    }

    public function delete(User $user, RetentionActivity $retentionActivity): bool
    {
        return true;
    }
}
