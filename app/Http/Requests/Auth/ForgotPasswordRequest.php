<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi permintaan reset password.
 */
class ForgotPasswordRequest extends FormRequest
{
    /**
     * Semua tamu boleh meminta reset password.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi email reset.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
        ];
    }
}
