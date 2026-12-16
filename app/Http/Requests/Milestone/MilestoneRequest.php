<?php

namespace App\Http\Requests\Milestone;

use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form milestone.
 */
class MilestoneRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'work_status' => ['required', Rule::enum(MilestoneWorkStatus::class)],
            'termin_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'payment_status' => ['required', Rule::enum(MilestonePaymentStatus::class)],
        ];
    }
}
