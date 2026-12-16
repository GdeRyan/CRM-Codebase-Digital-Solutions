<?php

namespace App\Http\Requests\Source;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi form tambah sumber.
 */
class StoreSourceRequest extends FormRequest
{
    /**
     * Semua pengguna login boleh menambah sumber.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi tambah sumber.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'unique:sources,name'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
