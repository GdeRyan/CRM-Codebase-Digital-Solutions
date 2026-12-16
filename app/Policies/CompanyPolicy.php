<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

/**
 * Policy ini mengatur akses data perusahaan.
 * MVP hanya memakai superadmin.
 */
class CompanyPolicy
{
    /**
     * Superadmin boleh melihat daftar.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Superadmin boleh melihat detail.
     */
    public function view(User $user, Company $company): bool
    {
        return true;
    }

    /**
     * Superadmin boleh menambah data.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Superadmin boleh mengubah data.
     */
    public function update(User $user, Company $company): bool
    {
        return true;
    }

    /**
     * Superadmin boleh menghapus data.
     */
    public function delete(User $user, Company $company): bool
    {
        return true;
    }
}
