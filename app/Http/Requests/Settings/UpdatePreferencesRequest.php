<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi preferensi pengguna.
 */
class UpdatePreferencesRequest extends FormRequest
{
    /**
     * Semua pengguna login boleh mengubah preferensinya.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi preferensi.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', Rule::in(['id', 'en'])],
            'theme' => ['required', Rule::in(['dark', 'light'])],
        ];
    }
}
