<?php

namespace App\Http\Requests\FollowUp;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Models\CompanyPic;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Request ini memvalidasi form tambah dan edit follow-up.
 */
class FollowUpRequest extends FormRequest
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
            'pic_id' => ['nullable', 'integer', 'exists:company_pics,id'],
            'trigger_mode' => ['required', Rule::enum(FollowUpTriggerMode::class)],
            'topic_type' => ['required', Rule::enum(FollowUpTopic::class)],
            'scheduled_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(FollowUpStatus::class)],
            'summary_notes' => ['nullable', 'string', 'max:5000'],
            'next_follow_up_at' => ['nullable', 'date', 'after_or_equal:scheduled_at'],
            'is_project_updated' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Validasi lintas field: proyek/PIC harus milik perusahaan, dan catatan wajib untuk status selesai/gagal.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['company_id', 'project_id', 'pic_id'])) {
                    return;
                }

                $companyId = (int) $this->input('company_id');

                if ($this->filled('project_id')) {
                    $project = Project::query()->find($this->integer('project_id'));

                    if ($project !== null && $project->company_id !== $companyId) {
                        $validator->errors()->add(
                            'project_id',
                            __('messages.follow_up_project_company_mismatch'),
                        );
                    }
                }

                if ($this->filled('pic_id')) {
                    $pic = CompanyPic::query()->find($this->integer('pic_id'));

                    if ($pic !== null && $pic->company_id !== $companyId) {
                        $validator->errors()->add(
                            'pic_id',
                            __('messages.follow_up_pic_company_mismatch'),
                        );
                    }
                }

                $status = FollowUpStatus::tryFrom((string) $this->input('status'));

                if (
                    $status !== null
                    && $status->isClosed()
                    && blank($this->input('summary_notes'))
                ) {
                    $validator->errors()->add(
                        'summary_notes',
                        __('messages.follow_up_summary_required'),
                    );
                }
            },
        ];
    }
}
