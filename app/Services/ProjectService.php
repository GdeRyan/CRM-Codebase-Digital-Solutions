<?php

namespace App\Services;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Service ini mengatur pembuatan dan perubahan data proyek.
 */
class ProjectService
{
    public function __construct(
        private readonly CompanyService $companies,
    ) {}

    /**
     * Simpan proyek baru.
     * Proyek pertama mengubah status perusahaan Baru menjadi Follow Up.
     */
    public function create(array $data, User $user): Project
    {
        return DB::transaction(function () use ($data, $user): Project {
            $company = Company::query()
                ->lockForUpdate()
                ->findOrFail($data['company_id']);

            $project = Project::create([
                'company_id' => $company->id,
                'name' => trim($data['name']),
                'description' => $this->nullable($data['description'] ?? null),
                'service_type' => $data['service_type'],
                'deadline' => $data['deadline'],
                'problem_solved' => $this->nullable($data['problem_solved'] ?? null),
                'required_features' => $this->nullable($data['required_features'] ?? null),
                'business_rules' => $this->nullable($data['business_rules'] ?? null),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            if ($company->status === CompanyStatus::Baru) {
                $this->companies->transitionStatus(
                    $company,
                    CompanyStatus::FollowUp,
                    CompanyStatusTrigger::ProjectCreated,
                    $user,
                );
            }

            return $project->load('company');
        });
    }

    private function nullable(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }
}
