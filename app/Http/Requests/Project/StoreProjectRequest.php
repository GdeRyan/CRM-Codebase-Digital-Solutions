<?php

namespace App\Http\Requests\Project;

use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form tambah proyek.
 */
class StoreProjectRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'deadline' => ['required', 'date'],
            'problem_solved' => ['nullable', 'string', 'max:5000'],
            'required_features' => ['nullable', 'string', 'max:5000'],
            'business_rules' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
