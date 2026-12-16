<?php

namespace App\Http\Requests\ComplexityRate;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi edit master kompleksitas fitur.
 */
class ComplexityRateRequest extends FormRequest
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
            'default_cost' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
