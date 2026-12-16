<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model ini mewakili akun pengguna.
 * Pengguna menyimpan preferensi aplikasi.
 */
#[Fillable([
    'name',
    'email',
    'avatar_url',
    'password',
    'locale',
    'theme',
    'is_active',
    'is_demo',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'last_login_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function companiesCreated(): HasMany
    {
        return $this->hasMany(Company::class, 'created_by');
    }

    public function companiesUpdated(): HasMany
    {
        return $this->hasMany(Company::class, 'updated_by');
    }

    public function projectsCreated(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    public function projectsUpdated(): HasMany
    {
        return $this->hasMany(Project::class, 'updated_by');
    }

    public function companyStatusChanges(): HasMany
    {
        return $this->hasMany(CompanyStatusLog::class, 'changed_by');
    }

    public function handledFollowUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'handled_by');
    }

    public function uploadedProposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'uploaded_by');
    }
}
