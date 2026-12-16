<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Trait ini memisahkan data demo dari data asli.
 * Scope global menyaring data sesuai akun yang login.
 * Data baru otomatis masuk ke dataset pengguna.
 */
trait BelongsToDataset
{
    /**
     * Daftarkan scope dan pengisian dataset otomatis.
     */
    protected static function bootBelongsToDataset(): void
    {
        static::addGlobalScope('dataset', function (Builder $builder): void {
            $user = Auth::user();

            if (! $user instanceof User) {
                return;
            }

            $builder->where(
                $builder->getModel()->qualifyColumn('is_demo'),
                (bool) $user->is_demo,
            );
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('is_demo') !== null) {
                return;
            }

            $user = Auth::user();

            if ($user instanceof User) {
                $model->setAttribute('is_demo', (bool) $user->is_demo);
            }
        });
    }
}
