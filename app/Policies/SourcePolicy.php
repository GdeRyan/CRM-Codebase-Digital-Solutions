<?php

namespace App\Policies;

use App\Models\Source;
use App\Models\User;

/**
 * Policy ini mengatur akses sumber klien.
 */
class SourcePolicy
{
    /**
     * Superadmin boleh melihat sumber.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Superadmin boleh menambah sumber.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Superadmin boleh mengubah sumber.
     */
    public function update(User $user, Source $source): bool
    {
        return true;
    }

    /**
     * Superadmin boleh menghapus sumber yang tidak dipakai.
     */
    public function delete(User $user, Source $source): bool
    {
        return true;
    }
}
