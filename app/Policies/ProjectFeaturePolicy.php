<?php

namespace App\Policies;

use App\Models\ProjectFeature;
use App\Models\User;

/**
 * Policy ini mengatur akses fitur proyek.
 */
class ProjectFeaturePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ProjectFeature $feature): bool
    {
        return true;
    }

    public function delete(User $user, ProjectFeature $feature): bool
    {
        return true;
    }
}
