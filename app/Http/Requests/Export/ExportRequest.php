<?php

namespace App\Http\Requests\Export;

use App\Enums\CompanyStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi filter export Excel.
 */
class ExportRequest extends FormRequest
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
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
            'status' => ['nullable', Rule::enum(CompanyStatus::class)],
            'source_id' => ['nullable', 'integer', 'exists:sources,id'],
        ];
    }
}
