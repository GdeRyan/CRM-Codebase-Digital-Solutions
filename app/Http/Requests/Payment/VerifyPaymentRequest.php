<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentVerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi verifikasi pembayaran.
 */
class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', Rule::enum(PaymentVerificationStatus::class)],
        ];
    }
}
