<?php

namespace App\Http\Requests\Source;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form edit sumber.
 */
class UpdateSourceRequest extends FormRequest
{
    /**
     * Semua pengguna login boleh mengubah sumber.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi edit sumber.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sources', 'name')->ignore($this->route('source')),
            ],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
