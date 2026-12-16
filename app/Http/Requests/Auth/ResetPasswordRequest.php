<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi password baru.
 */
class ResetPasswordRequest extends FormRequest
{
    /**
     * Semua tamu boleh mereset password dengan token.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi password baru.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
