<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form tambah pembayaran.
 */
class StorePaymentRequest extends FormRequest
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
            'contract_id' => ['required', 'integer', 'exists:contracts,id'],
            'milestone_id' => ['nullable', 'integer', 'exists:milestones,id'],
            'payment_type' => ['required', Rule::enum(PaymentType::class)],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999999999.99'],
            'proof_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }
}
