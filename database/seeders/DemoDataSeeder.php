<?php

namespace Database\Seeders;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ComplexityLevel;
use App\Enums\ContractStatus;
use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Enums\InvoiceStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneWorkStatus;
use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Enums\ProjectOutcome;
use App\Enums\ProposalStatus;
use App\Enums\RetentionActivityType;
use App\Enums\RetentionStatus;
use App\Enums\ServiceType;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\CompanyStatusLog;
use App\Models\ComplexityRate;
use App\Models\Contract;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\Milestone;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\ProjectFeatureLog;
use App\Models\Proposal;
use App\Models\RetentionActivity;
use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder ini membuat akun demo dan data contoh.
 * Data demo terpisah dari data asli.
 */
class DemoDataSeeder extends Seeder
{
    public const DEMO_EMAIL = 'admin@codebase.test';

    public const DEMO_PASSWORD = 'codebase@admin';

    public function run(): void
    {
        $this->call(SourceSeeder::class);
        $this->call(ComplexityRateSeeder::class);
        $this->call(WhatsAppTemplateSeeder::class);

        $demo = $this->ensureDemoUser();

        if (Company::withoutGlobalScopes()->where('is_demo', true)->exists()) {
            return;
        }

        DB::transaction(function () use ($demo): void {
            $sources = Source::query()->get()->keyBy('name');

            foreach ($this->demoCompanies() as $row) {
                $this->createCompanyRow($row, $sources, $demo);
            }
        });
    }

    public function ensureDemoUser(): User
    {
        $user = User::withTrashed()
            ->where('email', self::DEMO_EMAIL)
            ->first();

        $attributes = [
            'name' => 'Demo Superadmin',
            'email' => self::DEMO_EMAIL,
            'password' => Hash::make(self::DEMO_PASSWORD),
            'locale' => 'id',
            'theme' => 'dark',
            'is_active' => true,
            'is_demo' => true,
        ];

        if ($user !== null) {
            $user->forceFill($attributes + ['deleted_at' => null])->save();

            return $user;
        }

        return User::create($attributes);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  Collection<string, Source>  $sources
     */
    private function createCompanyRow(array $row, $sources, User $demo): void
    {
        $source = $sources->get($row['source']);
        $targetStatus = $row['status'];

        $company = Company::create([
            'name' => $row['name'],
            'normalized_name' => $this->normalizeName($row['name']),
            'sector' => $row['sector'],
            'address' => $row['address'],
            'website' => $row['website'] ?? null,
            'phone' => $row['phone'],
            'normalized_phone' => $row['phone'],
            'email' => $row['email'],
            'source_id' => $source?->id,
            'status' => CompanyStatus::Baru->value,
            'is_demo' => true,
            'created_by' => $demo->id,
            'updated_by' => $demo->id,
        ]);

        CompanyStatusLog::create([
            'company_id' => $company->id,
            'from_status' => null,
            'to_status' => CompanyStatus::Baru->value,
            'trigger_source' => CompanyStatusTrigger::InitialCreate->value,
            'changed_by' => $demo->id,
            'changed_at' => now()->subDays(20),
            'is_demo' => true,
        ]);

        $primaryPic = CompanyPic::create([
            'company_id' => $company->id,
            'name' => $row['pic']['name'],
            'position' => $row['pic']['position'],
            'phone' => $row['pic']['phone'],
            'normalized_phone' => $row['pic']['phone'],
            'email' => $row['pic']['email'],
            'is_primary' => true,
            'is_active' => true,
            'is_demo' => true,
        ]);

        if (isset($row['second_pic'])) {
            CompanyPic::create([
                'company_id' => $company->id,
                'name' => $row['second_pic']['name'],
                'position' => $row['second_pic']['position'],
                'phone' => $row['second_pic']['phone'],
                'normalized_phone' => $row['second_pic']['phone'],
                'email' => $row['second_pic']['email'],
                'is_primary' => false,
                'is_active' => true,
                'is_demo' => true,
            ]);
        }

        if ($targetStatus !== CompanyStatus::Baru) {
            $trigger = match ($targetStatus) {
                CompanyStatus::FollowUp => CompanyStatusTrigger::ProjectCreated,
                CompanyStatus::Aktif => CompanyStatusTrigger::PaymentVerified,
                default => CompanyStatusTrigger::Manual,
            };

            $company->update(['status' => $targetStatus->value]);

            CompanyStatusLog::create([
                'company_id' => $company->id,
                'from_status' => CompanyStatus::Baru->value,
                'to_status' => $targetStatus->value,
                'trigger_source' => $trigger->value,
                'changed_by' => $demo->id,
                'changed_at' => now()->subDays(12),
                'is_demo' => true,
            ]);
        }

        $createdProjects = [];

        foreach ($row['projects'] as $index => $projectRow) {
            $project = Project::create([
                'company_id' => $company->id,
                'name' => $projectRow['name'],
                'description' => $projectRow['description'],
                'service_type' => $projectRow['service_type']->value,
                'deadline' => now()->addDays($projectRow['deadline_days'])->toDateString(),
                'problem_solved' => $projectRow['problem_solved'],
                'required_features' => $projectRow['required_features'],
                'business_rules' => $projectRow['business_rules'],
                'final_outcome' => $projectRow['outcome']?->value,
                'outcome_reason' => $projectRow['outcome_reason'] ?? null,
                'decided_at' => $projectRow['outcome']
                    ? now()->subDays(2 + $index)
                    : null,
                'is_demo' => true,
                'created_by' => $demo->id,
                'updated_by' => $demo->id,
            ]);

            $project->timestamps = false;
            $project->forceFill([
                'created_at' => now()->subDays(10 + $index)->setTime(9, 0),
                'updated_at' => now()->subDays(10 + $index)->setTime(9, 0),
            ])->save();

            $createdProjects[] = $project;
        }

        $rates = ComplexityRate::query()->get()->keyBy('level_name');

        foreach ($row['features'] ?? [] as $featureRow) {
            if (! isset($createdProjects[$featureRow['project_index']])) {
                continue;
            }

            $rate = $rates->get($featureRow['complexity']->value);

            if ($rate === null) {
                continue;
            }

            $feature = ProjectFeature::create([
                'project_id' => $createdProjects[$featureRow['project_index']]->id,
                'complexity_rate_id' => $rate->id,
                'name' => $featureRow['name'],
                'feature_cost' => $featureRow['feature_cost'] ?? $rate->default_cost,
                'description' => $featureRow['description'],
                'priority' => $featureRow['priority']->value,
                'change_origin' => FeatureChangeOrigin::Awal->value,
                'status' => $featureRow['status']->value,
                'is_demo' => true,
            ]);

            foreach ($featureRow['rules'] ?? [] as $ruleRow) {
                $feature->rules()->create([
                    'rule_title' => $ruleRow['title'],
                    'rule_detail' => $ruleRow['detail'],
                    'is_active' => true,
                    'is_demo' => true,
                ]);
            }

            ProjectFeatureLog::create([
                'feature_id' => $feature->id,
                'follow_up_id' => null,
                'old_value' => null,
                'new_value' => $feature->name.' | awal',
                'old_cost' => null,
                'new_cost' => $feature->feature_cost,
                'changed_by' => $demo->id,
                'changed_at' => now()->subDays(9),
                'is_demo' => true,
            ]);
        }

        foreach (array_values($row['proposals'] ?? []) as $proposalRow) {
            if (! isset($createdProjects[$proposalRow['project_index']])) {
                continue;
            }

            Proposal::create([
                'project_id' => $createdProjects[$proposalRow['project_index']]->id,
                'follow_up_id' => null,
                'version_label' => $proposalRow['version_label'],
                'file_url' => null,
                'revision_notes' => $proposalRow['revision_notes'] ?? null,
                'snapshot_total_cost' => $proposalRow['snapshot_total_cost'],
                'status' => $proposalRow['status']->value,
                'is_approved' => $proposalRow['status'] === ProposalStatus::Approved,
                'uploaded_by' => $demo->id,
                'is_demo' => true,
            ]);
        }

        foreach ($row['contracts'] ?? [] as $contractRow) {
            if (! isset($createdProjects[$contractRow['project_index']])) {
                continue;
            }

            $contract = Contract::create([
                'company_id' => $company->id,
                'project_id' => $createdProjects[$contractRow['project_index']]->id,
                'contract_number' => 'SPK/'.now()->format('Y').'/'.$contractRow['number_suffix'],
                'base_contract_value' => $contractRow['base_contract_value'],
                'contract_file_url' => null,
                'signed_file_url' => null,
                'status' => $contractRow['status']->value,
                'is_approved_signed' => $contractRow['status']->requiresSignedDocument(),
                'approved_by_name' => $contractRow['approved_by_name'] ?? null,
                'signed_at' => isset($contractRow['signed_days_ago'])
                    ? now()->subDays($contractRow['signed_days_ago'])
                    : null,
                'is_demo' => true,
            ]);

            $milestoneModels = [];

            foreach (array_values($contractRow['milestones'] ?? []) as $index => $milestoneRow) {
                $milestoneModels[] = Milestone::create([
                    'project_id' => $contract->project_id,
                    'contract_id' => $contract->id,
                    'sequence_no' => $index + 1,
                    'title' => $milestoneRow['title'],
                    'due_date' => now()->addDays($milestoneRow['due_days'])->toDateString(),
                    'work_status' => $milestoneRow['work_status']->value,
                    'termin_amount' => $milestoneRow['termin_amount'],
                    'payment_status' => $milestoneRow['payment_status']->value,
                    'is_demo' => true,
                ]);
            }

            $paymentModels = [];

            foreach ($contractRow['payments'] ?? [] as $paymentRow) {
                $paymentModels[] = Payment::create([
                    'contract_id' => $contract->id,
                    'milestone_id' => isset($paymentRow['milestone_index'], $milestoneModels[$paymentRow['milestone_index']])
                        ? $milestoneModels[$paymentRow['milestone_index']]->id
                        : null,
                    'payment_type' => $paymentRow['payment_type']->value,
                    'amount' => $paymentRow['amount'],
                    'proof_file_url' => null,
                    'verification_status' => $paymentRow['verification_status']->value,
                    'paid_at' => $paymentRow['verification_status'] === PaymentVerificationStatus::Terverifikasi
                        ? now()->subDays($paymentRow['paid_days_ago'] ?? 3)
                        : null,
                    'is_demo' => true,
                ]);
            }

            foreach ($contractRow['invoices'] ?? [] as $invoiceRow) {
                Invoice::create([
                    'contract_id' => $contract->id,
                    'milestone_id' => isset($invoiceRow['milestone_index'], $milestoneModels[$invoiceRow['milestone_index']])
                        ? $milestoneModels[$invoiceRow['milestone_index']]->id
                        : null,
                    'payment_id' => isset($invoiceRow['payment_index'], $paymentModels[$invoiceRow['payment_index']])
                        ? $paymentModels[$invoiceRow['payment_index']]->id
                        : null,
                    'invoice_number' => 'INV/'.now()->format('Y').'/'.$invoiceRow['number_suffix'],
                    'issue_date' => now()->subDays($invoiceRow['issue_days_ago'])->toDateString(),
                    'due_date' => isset($invoiceRow['due_days'])
                        ? now()->addDays($invoiceRow['due_days'])->toDateString()
                        : null,
                    'amount' => $invoiceRow['amount'],
                    'status' => $invoiceRow['status']->value,
                    'notes' => $invoiceRow['notes'] ?? null,
                    'paid_at' => $invoiceRow['status'] === InvoiceStatus::Lunas
                        ? now()->subDays(3)
                        : null,
                    'is_demo' => true,
                ]);
            }
        }

        foreach (array_values($row['follow_ups'] ?? []) as $index => $followUpRow) {
            FollowUp::create([
                'company_id' => $company->id,
                'project_id' => isset($followUpRow['project_index']) && isset($createdProjects[$followUpRow['project_index']])
                    ? $createdProjects[$followUpRow['project_index']]->id
                    : null,
                'handled_by' => $demo->id,
                'pic_id' => $primaryPic->id,
                'stage_no' => $index + 1,
                'trigger_mode' => $followUpRow['trigger_mode']->value,
                'topic_type' => $followUpRow['topic_type']->value,
                'scheduled_at' => now()
                    ->addDays($followUpRow['offset_days'])
                    ->setTime($followUpRow['hour'] ?? 10, 0),
                'status' => $followUpRow['status']->value,
                'summary_notes' => $followUpRow['summary_notes'] ?? null,
                'next_follow_up_at' => isset($followUpRow['next_offset_days'])
                    ? now()->addDays($followUpRow['next_offset_days'])->setTime(10, 0)
                    : null,
                'is_project_updated' => (bool) ($followUpRow['is_project_updated'] ?? false),
                'is_demo' => true,
            ]);
        }

        foreach (array_values($row['retention_activities'] ?? []) as $retentionRow) {
            RetentionActivity::create([
                'company_id' => $company->id,
                'project_id' => isset($retentionRow['project_index']) && isset($createdProjects[$retentionRow['project_index']])
                    ? $createdProjects[$retentionRow['project_index']]->id
                    : null,
                'handled_by' => $demo->id,
                'activity_type' => $retentionRow['activity_type']->value,
                'title' => $retentionRow['title'],
                'notes' => $retentionRow['notes'] ?? null,
                'activity_date' => now()->subDays($retentionRow['days_ago'])->toDateString(),
                'status' => $retentionRow['status']->value,
                'next_follow_up_at' => isset($retentionRow['next_offset_days'])
                    ? now()->addDays($retentionRow['next_offset_days'])->toDateString()
                    : null,
                'is_demo' => true,
            ]);
        }
    }

    private function normalizeName(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9 ]/', ' ')
            ->squish()
            ->toString();
    }

    /**
     * Data contoh perusahaan dan proyek.
     *
     * @return array<int, array<string, mixed>>
     */
    private function demoCompanies(): array
    {
        return [
            [
                'name' => 'PT Nusantara Kreatif',
                'sector' => 'Teknologi',
                'address' => 'Jakarta Selatan',
                'website' => 'https://nusantarakreatif.test',
                'phone' => '6281255500101',
                'email' => 'hello@nusantarakreatif.test',
                'source' => 'WhatsApp',
                'status' => CompanyStatus::FollowUp,
                'pic' => [
                    'name' => 'Rina Wijaya',
                    'position' => 'Marketing Manager',
                    'phone' => '6281255500101',
                    'email' => 'rina@nusantarakreatif.test',
                ],
                'projects' => [
                    [
                        'name' => 'Website Company Profile',
                        'description' => 'Company profile baru untuk memperkuat branding perusahaan.',
                        'service_type' => ServiceType::Website,
                        'deadline_days' => 45,
                        'problem_solved' => 'Website lama sulit diperbarui dan tidak responsif di mobile.',
                        'required_features' => 'Profil perusahaan, portofolio proyek, halaman kontak, form prospek.',
                        'business_rules' => 'Setiap formulir masuk harus tersimpan sebagai prospek baru.',
                        'outcome' => null,
                    ],
                ],
                'follow_ups' => [
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Inbound,
                        'topic_type' => FollowUpTopic::Negosiasi,
                        'offset_days' => -2,
                        'hour' => 14,
                        'status' => FollowUpStatus::Done,
                        'summary_notes' => 'Diskusi awal kebutuhan website dan estimasi fitur.',
                        'is_project_updated' => true,
                    ],
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Negosiasi,
                        'offset_days' => 0,
                        'hour' => 10,
                        'status' => FollowUpStatus::Pending,
                        'next_offset_days' => 2,
                    ],
                ],
            ],
            [
                'name' => 'CV Sinar Abadi',
                'sector' => 'Retail',
                'address' => 'Surabaya',
                'website' => 'https://sinarabadi.test',
                'phone' => '6281355500102',
                'email' => 'admin@sinarabadi.test',
                'source' => 'Email',
                'status' => CompanyStatus::Baru,
                'pic' => [
                    'name' => 'Budi Santoso',
                    'position' => 'Direktur',
                    'phone' => '6281355500102',
                    'email' => 'budi@sinarabadi.test',
                ],
                'projects' => [],
            ],
            [
                'name' => 'PT Bumi Teknologi',
                'sector' => 'Teknologi',
                'address' => 'Bandung',
                'website' => 'https://bumiteknologi.test',
                'phone' => '6282255500103',
                'email' => 'hello@bumiteknologi.test',
                'source' => 'Referral',
                'status' => CompanyStatus::FollowUp,
                'pic' => [
                    'name' => 'Siti Rahma',
                    'position' => 'Product Owner',
                    'phone' => '6282255500103',
                    'email' => 'siti@bumiteknologi.test',
                ],
                'second_pic' => [
                    'name' => 'Dedi Firmansyah',
                    'position' => 'Finance',
                    'phone' => '6282255500113',
                    'email' => 'dedi@bumiteknologi.test',
                ],
                'projects' => [
                    [
                        'name' => 'Aplikasi Kasir',
                        'description' => 'Aplikasi kasir untuk toko dan gudang cabang.',
                        'service_type' => ServiceType::MobileApps,
                        'deadline_days' => 75,
                        'problem_solved' => 'Pencatatan stok masih manual dan sering selisih.',
                        'required_features' => 'Transaksi kasir, stok barang, laporan harian, multi cabang.',
                        'business_rules' => 'Stok tidak boleh minus saat transaksi disimpan.',
                        'outcome' => null,
                    ],
                ],
                'features' => [
                    [
                        'project_index' => 0,
                        'name' => 'Manajemen Stok & Transaksi Kasir',
                        'complexity' => ComplexityLevel::Kompleks,
                        'feature_cost' => 6000000,
                        'description' => 'Transaksi kasir, stok barang, dan laporan harian.',
                        'priority' => FeaturePriority::Mvp,
                        'status' => FeatureStatus::Pengerjaan,
                        'rules' => [
                            [
                                'title' => 'Stok tidak minus',
                                'detail' => 'Stok tidak boleh minus saat transaksi disimpan.',
                            ],
                        ],
                    ],
                ],
                'follow_ups' => [
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Negosiasi,
                        'offset_days' => -1,
                        'hour' => 11,
                        'status' => FollowUpStatus::Pending,
                        'next_offset_days' => 1,
                    ],
                ],
            ],
            [
                'name' => 'PT Arunika Media',
                'sector' => 'Media',
                'address' => 'Yogyakarta',
                'website' => 'https://arunikamedia.test',
                'phone' => '6281255500104',
                'email' => 'redaksi@arunikamedia.test',
                'source' => 'Iklan',
                'status' => CompanyStatus::Proposal,
                'pic' => [
                    'name' => 'Dimas Pratama',
                    'position' => 'Editor',
                    'phone' => '6281255500104',
                    'email' => 'dimas@arunikamedia.test',
                ],
                'projects' => [
                    [
                        'name' => 'Landing Page Kampanye',
                        'description' => 'Landing page peluncuran produk baru.',
                        'service_type' => ServiceType::LandingPage,
                        'deadline_days' => 21,
                        'problem_solved' => 'Materi kampanye tersebar di banyak kanal.',
                        'required_features' => 'Hero section, formulir pendaftaran, integrasi WhatsApp.',
                        'business_rules' => 'Data pendaftar wajib tervalidasi sebelum disimpan.',
                        'outcome' => null,
                    ],
                ],
                'features' => [
                    [
                        'project_index' => 0,
                        'name' => 'Formulir Pendaftaran',
                        'complexity' => ComplexityLevel::Ringan,
                        'feature_cost' => 1500000,
                        'description' => 'Formulir pendaftaran kampanye dengan validasi data.',
                        'priority' => FeaturePriority::Mvp,
                        'status' => FeatureStatus::Selesai,
                        'rules' => [
                            [
                                'title' => 'Validasi email',
                                'detail' => 'Email wajib berformat valid dan unik.',
                            ],
                        ],
                    ],
                ],
                'proposals' => [
                    [
                        'project_index' => 0,
                        'version_label' => 'v1.0',
                        'snapshot_total_cost' => 12500000,
                        'status' => ProposalStatus::Sent,
                    ],
                ],
                'contracts' => [
                    [
                        'project_index' => 0,
                        'number_suffix' => '0003',
                        'base_contract_value' => 12500000,
                        'status' => ContractStatus::Draft,
                        'milestones' => [
                            [
                                'title' => 'Pelunasan Landing Page',
                                'due_days' => 21,
                                'work_status' => MilestoneWorkStatus::BelumMulai,
                                'termin_amount' => 12500000,
                                'payment_status' => MilestonePaymentStatus::Pending,
                            ],
                        ],
                    ],
                ],
                'follow_ups' => [
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Proposal,
                        'offset_days' => -3,
                        'hour' => 13,
                        'status' => FollowUpStatus::Done,
                        'summary_notes' => 'Proposal sudah dikirim dan sedang ditinjau klien.',
                    ],
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Proposal,
                        'offset_days' => 2,
                        'hour' => 15,
                        'status' => FollowUpStatus::Pending,
                        'next_offset_days' => 4,
                    ],
                ],
            ],
            [
                'name' => 'PT Cakrawala Digital',
                'sector' => 'Media',
                'address' => 'Jakarta Pusat',
                'website' => 'https://cakrawaladigital.test',
                'phone' => '6281255500107',
                'email' => 'project@cakrawaladigital.test',
                'source' => 'Referral',
                'status' => CompanyStatus::Aktif,
                'pic' => [
                    'name' => 'Maya Putri',
                    'position' => 'Project Lead',
                    'phone' => '6281255500107',
                    'email' => 'maya@cakrawaladigital.test',
                ],
                'projects' => [
                    [
                        'name' => 'Portal Berita',
                        'description' => 'Portal berita dengan banyak editor dan kategori.',
                        'service_type' => ServiceType::Website,
                        'deadline_days' => 60,
                        'problem_solved' => 'Publikasi berita masih melalui media sosial.',
                        'required_features' => 'Manajemen artikel, kategori, editor, SEO dasar.',
                        'business_rules' => 'Artikel hanya tampil setelah disetujui editor.',
                        'outcome' => ProjectOutcome::Deal,
                    ],
                    [
                        'name' => 'Dashboard Redaksi',
                        'description' => 'Dashboard ringkasan performa artikel.',
                        'service_type' => ServiceType::Dashboard,
                        'deadline_days' => 40,
                        'problem_solved' => 'Tim redaksi tidak memiliki data performa terpusat.',
                        'required_features' => 'Statistik artikel, filter tanggal, export laporan.',
                        'business_rules' => 'Hanya pengguna terautentikasi yang bisa melihat data.',
                        'outcome' => null,
                    ],
                ],
                'features' => [
                    [
                        'project_index' => 0,
                        'name' => 'Manajemen Artikel & Editor',
                        'complexity' => ComplexityLevel::Kompleks,
                        'feature_cost' => 6000000,
                        'description' => 'Editor artikel, kategori, dan alur persetujuan redaksi.',
                        'priority' => FeaturePriority::Mvp,
                        'status' => FeatureStatus::Pengerjaan,
                        'rules' => [
                            [
                                'title' => 'Approval editor',
                                'detail' => 'Artikel hanya tampil setelah disetujui editor.',
                            ],
                            [
                                'title' => 'Riwayat versi',
                                'detail' => 'Setiap perubahan artikel menyimpan versi sebelumnya.',
                            ],
                        ],
                    ],
                    [
                        'project_index' => 0,
                        'name' => 'SEO Dasar',
                        'complexity' => ComplexityLevel::Sedang,
                        'feature_cost' => 3000000,
                        'description' => 'Meta title, meta description, dan sitemap otomatis.',
                        'priority' => FeaturePriority::Tinggi,
                        'status' => FeatureStatus::Pending,
                    ],
                ],
                'proposals' => [
                    [
                        'project_index' => 0,
                        'version_label' => 'v1.0',
                        'snapshot_total_cost' => 55000000,
                        'status' => ProposalStatus::Approved,
                    ],
                    [
                        'project_index' => 1,
                        'version_label' => 'v1.0',
                        'snapshot_total_cost' => 28000000,
                        'status' => ProposalStatus::Draft,
                    ],
                ],
                'contracts' => [
                    [
                        'project_index' => 0,
                        'number_suffix' => '0001',
                        'base_contract_value' => 55000000,
                        'status' => ContractStatus::Aktif,
                        'approved_by_name' => 'Maya Putri',
                        'signed_days_ago' => 5,
                        'milestones' => [
                            [
                                'title' => 'DP 50%',
                                'due_days' => 7,
                                'work_status' => MilestoneWorkStatus::Selesai,
                                'termin_amount' => 27500000,
                                'payment_status' => MilestonePaymentStatus::Lunas,
                            ],
                            [
                                'title' => 'Pelunasan 50%',
                                'due_days' => 30,
                                'work_status' => MilestoneWorkStatus::Dikerjakan,
                                'termin_amount' => 27500000,
                                'payment_status' => MilestonePaymentStatus::Pending,
                            ],
                        ],
                        'payments' => [
                            [
                                'milestone_index' => 0,
                                'payment_type' => PaymentType::Dp,
                                'amount' => 27500000,
                                'verification_status' => PaymentVerificationStatus::Terverifikasi,
                                'paid_days_ago' => 4,
                            ],
                            [
                                'milestone_index' => 1,
                                'payment_type' => PaymentType::Pelunasan,
                                'amount' => 27500000,
                                'verification_status' => PaymentVerificationStatus::Pending,
                            ],
                        ],
                        'invoices' => [
                            [
                                'number_suffix' => '0001',
                                'milestone_index' => 0,
                                'payment_index' => 0,
                                'issue_days_ago' => 6,
                                'due_days' => -1,
                                'amount' => 27500000,
                                'status' => InvoiceStatus::Lunas,
                                'notes' => 'Invoice DP 50% Portal Berita.',
                            ],
                            [
                                'number_suffix' => '0002',
                                'milestone_index' => 1,
                                'issue_days_ago' => 1,
                                'due_days' => 13,
                                'amount' => 27500000,
                                'status' => InvoiceStatus::Terkirim,
                                'notes' => 'Invoice pelunasan 50% Portal Berita.',
                            ],
                        ],
                    ],
                ],
                'follow_ups' => [
                    [
                        'project_index' => 1,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Penambahan,
                        'offset_days' => 3,
                        'hour' => 9,
                        'status' => FollowUpStatus::Pending,
                        'next_offset_days' => 5,
                    ],
                ],
            ],
            [
                'name' => 'CV Rasa Nusantara',
                'sector' => 'Kuliner',
                'address' => 'Solo',
                'website' => 'https://rasanusantara.test',
                'phone' => '6281255500112',
                'email' => 'hello@rasanusantara.test',
                'source' => 'Media Sosial',
                'status' => CompanyStatus::Retensi,
                'pic' => [
                    'name' => 'Dewi Anggraini',
                    'position' => 'Owner',
                    'phone' => '6281255500112',
                    'email' => 'dewi@rasanusantara.test',
                ],
                'proposals' => [
                    [
                        'project_index' => 0,
                        'version_label' => 'v1.0',
                        'snapshot_total_cost' => 15000000,
                        'status' => ProposalStatus::Approved,
                    ],
                ],
                'contracts' => [
                    [
                        'project_index' => 0,
                        'number_suffix' => '0002',
                        'base_contract_value' => 15000000,
                        'status' => ContractStatus::Selesai,
                        'approved_by_name' => 'Dewi Anggraini',
                        'signed_days_ago' => 15,
                        'milestones' => [
                            [
                                'title' => 'Pelunasan Website Katalog',
                                'due_days' => -5,
                                'work_status' => MilestoneWorkStatus::Selesai,
                                'termin_amount' => 15000000,
                                'payment_status' => MilestonePaymentStatus::Lunas,
                            ],
                        ],
                        'payments' => [
                            [
                                'milestone_index' => 0,
                                'payment_type' => PaymentType::Pelunasan,
                                'amount' => 15000000,
                                'verification_status' => PaymentVerificationStatus::Terverifikasi,
                                'paid_days_ago' => 8,
                            ],
                        ],
                        'invoices' => [
                            [
                                'number_suffix' => '0003',
                                'milestone_index' => 0,
                                'payment_index' => 0,
                                'issue_days_ago' => 12,
                                'due_days' => -5,
                                'amount' => 15000000,
                                'status' => InvoiceStatus::Lunas,
                                'notes' => 'Invoice pelunasan Website Katalog Produk.',
                            ],
                        ],
                    ],
                ],
                'projects' => [
                    [
                        'name' => 'Website Katalog Produk',
                        'description' => 'Katalog produk makanan untuk pelanggan.',
                        'service_type' => ServiceType::Website,
                        'deadline_days' => 30,
                        'problem_solved' => 'Pesanan masih tercampur di chat WhatsApp.',
                        'required_features' => 'Katalog produk, kategori, tombol pesan WhatsApp.',
                        'business_rules' => 'Harga produk mengikuti data katalog terbaru.',
                        'outcome' => ProjectOutcome::Deal,
                    ],
                ],
                'retention_activities' => [
                    [
                        'project_index' => 0,
                        'activity_type' => RetentionActivityType::Monitoring,
                        'title' => 'Monitoring performa website pasca-launching',
                        'notes' => 'Kecepatan halaman stabil dan tidak ada error server selama minggu pertama.',
                        'days_ago' => 8,
                        'status' => RetentionStatus::Selesai,
                    ],
                    [
                        'project_index' => 0,
                        'activity_type' => RetentionActivityType::Maintenance,
                        'title' => 'Pembaruan katalog dan optimasi gambar produk',
                        'notes' => 'Gambar produk dikompres dan katalog diperbarui dengan produk terbaru.',
                        'days_ago' => 4,
                        'status' => RetentionStatus::Selesai,
                    ],
                    [
                        'project_index' => 0,
                        'activity_type' => RetentionActivityType::BugFix,
                        'title' => 'Perbaikan tombol pesan WhatsApp di halaman produk',
                        'notes' => 'Tombol pesan WhatsApp sebelumnya tidak membawa nama produk. Perlu verifikasi ulang setelah deploy.',
                        'days_ago' => 2,
                        'status' => RetentionStatus::TindakLanjut,
                        'next_offset_days' => -1,
                    ],
                    [
                        'project_index' => 0,
                        'activity_type' => RetentionActivityType::CheckIn,
                        'title' => 'Check-in kepuasan klien setelah dua minggu',
                        'notes' => 'Klien meminta jadwal pelatihan admin tambahan untuk pengelolaan katalog.',
                        'days_ago' => 1,
                        'status' => RetentionStatus::TindakLanjut,
                        'next_offset_days' => 2,
                    ],
                ],
            ],
            [
                'name' => 'PT Mega Konstruksi',
                'sector' => 'Konstruksi',
                'address' => 'Balikpapan',
                'website' => 'https://megakonstruksi.test',
                'phone' => '6281355500111',
                'email' => 'admin@megakonstruksi.test',
                'source' => 'Lainnya',
                'status' => CompanyStatus::FollowUp,
                'pic' => [
                    'name' => 'Hendra Gunawan',
                    'position' => 'Direktur',
                    'phone' => '6281355500111',
                    'email' => 'hendra@megakonstruksi.test',
                ],
                'projects' => [
                    [
                        'name' => 'Website Proyek Konstruksi',
                        'description' => 'Website profil proyek konstruksi.',
                        'service_type' => ServiceType::Website,
                        'deadline_days' => 35,
                        'problem_solved' => 'Portofolio proyek belum terdokumentasi online.',
                        'required_features' => 'Profil proyek, galeri foto, formulir kontak.',
                        'business_rules' => 'Galeri hanya menampilkan proyek yang sudah selesai.',
                        'outcome' => ProjectOutcome::Lost,
                        'outcome_reason' => 'Anggaran belum tersedia.',
                    ],
                ],
                'proposals' => [
                    [
                        'project_index' => 0,
                        'version_label' => 'v1.0',
                        'snapshot_total_cost' => 25000000,
                        'status' => ProposalStatus::Rejected,
                        'revision_notes' => 'Anggaran belum tersedia.',
                    ],
                ],
                'follow_ups' => [
                    [
                        'project_index' => 0,
                        'trigger_mode' => FollowUpTriggerMode::Outbound,
                        'topic_type' => FollowUpTopic::Negosiasi,
                        'offset_days' => -1,
                        'hour' => 16,
                        'status' => FollowUpStatus::Fail,
                        'summary_notes' => 'Klien tidak tersedia saat dihubungi.',
                    ],
                ],
            ],
            [
                'name' => 'CV Mandiri Kreatif',
                'sector' => 'Kreatif',
                'address' => 'Denpasar',
                'website' => 'https://mandirikreatif.test',
                'phone' => '6281355500108',
                'email' => 'studio@mandirikreatif.test',
                'source' => 'Website',
                'status' => CompanyStatus::Baru,
                'pic' => [
                    'name' => 'Agung Saputra',
                    'position' => 'Creative Director',
                    'phone' => '6281355500108',
                    'email' => 'agung@mandirikreatif.test',
                ],
                'projects' => [],
            ],
        ];
    }
}
