<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi perubahan profil.
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * Semua pengguna login boleh mengubah profilnya.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi profil.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
        ];
    }
}
