<?php

namespace App\Http\Requests\Contract;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi form tambah kontrak.
 */
class StoreContractRequest extends FormRequest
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
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'base_contract_value' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'approved_by_name' => ['nullable', 'string', 'max:255'],
            'signed_at' => ['nullable', 'date'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'signed_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
