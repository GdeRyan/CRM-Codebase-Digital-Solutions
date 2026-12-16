<?php

namespace App\Policies;

use App\Models\ComplexityRate;
use App\Models\User;

/**
 * Policy ini mengatur akses master kompleksitas.
 */
class ComplexityRatePolicy
{
    public function update(User $user, ComplexityRate $complexityRate): bool
    {
        return true;
    }
}
