<?php

namespace App\Http\Requests\Feature;

use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Request ini memvalidasi form fitur proyek dan aturan fiturnya.
 */
class ProjectFeatureRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'complexity_rate_id' => ['required', 'integer', 'exists:complexity_rates,id'],
            'feature_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'priority' => ['required', Rule::enum(FeaturePriority::class)],
            'change_origin' => ['required', Rule::enum(FeatureChangeOrigin::class)],
            'status' => ['required', Rule::enum(FeatureStatus::class)],
            'follow_up_id' => ['nullable', 'integer', 'exists:follow_ups,id'],
            'rules' => ['nullable', 'array'],
            'rules.*.rule_title' => ['required_with:rules.*.rule_detail', 'nullable', 'string', 'max:255'],
            'rules.*.rule_detail' => ['required_with:rules.*.rule_title', 'nullable', 'string', 'max:5000'],
            'rules.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
