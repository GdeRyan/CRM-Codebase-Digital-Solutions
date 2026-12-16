<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi perubahan password.
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * Semua pengguna login boleh mengubah passwordnya.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi password.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
