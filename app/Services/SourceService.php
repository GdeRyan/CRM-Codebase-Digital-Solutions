<?php

namespace App\Services;

use App\Models\Source;
use Illuminate\Validation\ValidationException;

/**
 * Service ini mengatur sumber klien.
 * Sumber yang sudah dipakai peluang tidak boleh dihapus.
 */
class SourceService
{
    /**
     * Tambah sumber baru.
     */
    public function create(array $data): Source
    {
        return Source::create($this->attributes($data));
    }

    /**
     * Perbarui sumber.
     */
    public function update(Source $source, array $data): Source
    {
        $source->update($this->attributes($data, $source));

        return $source->refresh();
    }

    /**
     * Hapus sumber jika belum pernah dipakai perusahaan.
     *
     * @throws ValidationException
     */
    public function delete(Source $source): void
    {
        if ($source->companies()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'source' => __('messages.source_in_use'),
            ]);
        }

        $source->delete();
    }

    /**
     * Susun atribut sumber.
     *
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Source $source = null): array
    {
        return [
            'name' => trim($data['name']),
            'icon' => $data['icon'] ?? $source?->icon,
            'color' => $data['color'] ?? $source?->color,
            'sort_order' => array_key_exists('sort_order', $data)
                ? (int) $data['sort_order']
                : ($source?->sort_order ?? 0),
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : ($source?->is_active ?? true),
        ];
    }
}
