<?php

namespace App\Http\Requests\Retention;

use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Request ini memvalidasi form tambah dan edit aktivitas retensi.
 */
class RetentionActivityRequest extends FormRequest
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
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'activity_type' => ['required', Rule::enum(RetentionActivityType::class)],
            'title' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'activity_date' => ['required', 'date'],
            'status' => ['required', Rule::enum(RetentionStatus::class)],
            'next_follow_up_at' => ['nullable', 'date', 'after_or_equal:activity_date'],
        ];
    }

    /**
     * Validasi lintas field: jadwal tindak lanjut wajib untuk status tindak lanjut.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('status')) {
                    return;
                }

                $status = RetentionStatus::tryFrom((string) $this->input('status'));

                if (
                    $status !== null
                    && $status->requiresFollowUpDate()
                    && blank($this->input('next_follow_up_at'))
                ) {
                    $validator->errors()->add(
                        'next_follow_up_at',
                        __('messages.retention_next_follow_up_required'),
                    );
                }
            },
        ];
    }
}
