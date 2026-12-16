<?php

namespace App\Http\Requests\Proposal;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request ini memvalidasi form tambah proposal.
 */
class StoreProposalRequest extends FormRequest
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
            'follow_up_id' => ['nullable', 'integer', 'exists:follow_ups,id'],
            'snapshot_total_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'revision_notes' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
