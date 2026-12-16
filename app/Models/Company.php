<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili data perusahaan klien.
 * Status dan sumber prospek disimpan di perusahaan.
 */
#[Fillable([
    'name',
    'normalized_name',
    'sector',
    'address',
    'website',
    'phone',
    'normalized_phone',
    'email',
    'source_id',
    'status',
    'is_demo',
    'created_by',
    'updated_by',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    /**
     * Cast atribut ke tipe data.
     */
    protected function casts(): array
    {
        return [
            'status' => CompanyStatus::class,
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Perusahaan memiliki banyak PIC.
     */
    public function pics(): HasMany
    {
        return $this->hasMany(CompanyPic::class);
    }

    /**
     * Perusahaan memiliki satu PIC utama.
     */
    public function primaryPic(): HasOne
    {
        return $this->hasOne(CompanyPic::class)->where('is_primary', true);
    }

    /**
     * Perusahaan memiliki banyak proyek.
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Perusahaan memiliki riwayat perubahan status.
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(CompanyStatusLog::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    /**
     * Perusahaan memiliki aktivitas follow-up.
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    /**
     * Sumber prospek perusahaan.
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /**
     * Pembuat data perusahaan.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Pengubah terakhir data perusahaan.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
