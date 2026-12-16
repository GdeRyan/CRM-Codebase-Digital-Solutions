<?php

namespace App\Http\Requests\Proposal;

use App\Enums\ProposalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Request ini memvalidasi perubahan status proposal.
 */
class UpdateProposalStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(ProposalStatus::class)],
            'revision_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['status', 'revision_notes'])) {
                    return;
                }

                $status = ProposalStatus::tryFrom((string) $this->input('status'));

                if ($status !== null && $status->requiresNotes() && blank($this->input('revision_notes'))) {
                    $validator->errors()->add(
                        'revision_notes',
                        __('messages.proposal_notes_required'),
                    );
                }
            },
        ];
    }
}
