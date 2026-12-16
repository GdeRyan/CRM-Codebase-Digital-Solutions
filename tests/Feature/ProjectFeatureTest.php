<?php

namespace Tests\Feature;

use App\Enums\ComplexityLevel;
use App\Enums\FeatureChangeOrigin;
use App\Enums\FeaturePriority;
use App\Enums\FeatureStatus;
use App\Models\ComplexityRate;
use App\Models\FeatureRule;
use App\Models\Project;
use App\Models\ProjectFeature;
use App\Models\ProjectFeatureLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProjectFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_settings_page_exposes_and_updates_complexity_rates(): void
    {
        $rate = ComplexityRate::factory()->create([
            'level_name' => ComplexityLevel::Sedang->value,
            'default_cost' => 3000000,
            'is_active' => true,
        ]);

        $this->get('/settings?tab=complexity-rates')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->where('tab', 'complexity-rates')
                ->has('complexityRates', 1)
                ->where('complexityRates.0.default_cost', 3000000));

        $this->put("/settings/complexity-rates/{$rate->id}", [
            'default_cost' => 4500000,
            'is_active' => false,
        ])->assertRedirect(route('settings.index', ['tab' => 'complexity-rates']));

        $this->assertDatabaseHas('complexity_rates', [
            'id' => $rate->id,
            'default_cost' => 4500000,
            'is_active' => false,
        ]);
    }

    public function test_project_feature_uses_complexity_default_cost_and_creates_rules_and_log(): void
    {
        $project = Project::factory()->create();
        $rate = ComplexityRate::factory()->create([
            'level_name' => ComplexityLevel::Kompleks->value,
            'default_cost' => 6000000,
        ]);

        $this->post("/projects/{$project->id}/features", [
            'name' => 'Manajemen Artikel',
            'description' => 'Editor artikel dan kategori.',
            'complexity_rate_id' => $rate->id,
            'priority' => FeaturePriority::Mvp->value,
            'change_origin' => FeatureChangeOrigin::Awal->value,
            'status' => FeatureStatus::Pending->value,
            'rules' => [
                [
                    'rule_title' => 'Approval editor',
                    'rule_detail' => 'Artikel tampil setelah disetujui editor.',
                    'is_active' => true,
                ],
                [
                    'rule_title' => 'Riwayat versi',
                    'rule_detail' => 'Menyimpan versi sebelumnya.',
                ],
            ],
        ])->assertRedirect();

        $feature = ProjectFeature::firstOrFail();

        $this->assertSame($project->id, $feature->project_id);
        $this->assertSame($rate->id, $feature->complexity_rate_id);
        $this->assertSame('6000000.00', $feature->feature_cost);
        $this->assertSame(FeaturePriority::Mvp, $feature->priority);
        $this->assertCount(2, $feature->rules);

        $log = ProjectFeatureLog::firstOrFail();
        $this->assertNull($log->old_value);
        $this->assertNull($log->old_cost);
        $this->assertSame('6000000.00', $log->new_cost);
        $this->assertNotNull($log->new_value);
        $this->assertSame($this->user->id, $log->changed_by);
    }

    public function test_feature_can_override_cost_and_update_with_history_log(): void
    {
        $project = Project::factory()->create();
        $light = ComplexityRate::factory()->create([
            'level_name' => ComplexityLevel::Ringan->value,
            'default_cost' => 1500000,
        ]);
        $complex = ComplexityRate::factory()->create([
            'level_name' => ComplexityLevel::Kompleks->value,
            'default_cost' => 6000000,
        ]);

        $this->post("/projects/{$project->id}/features", [
            'name' => 'Landing Page',
            'complexity_rate_id' => $light->id,
            'feature_cost' => 2500000,
            'priority' => FeaturePriority::Tinggi->value,
            'change_origin' => FeatureChangeOrigin::Awal->value,
            'status' => FeatureStatus::Pending->value,
        ])->assertRedirect();

        $feature = ProjectFeature::firstOrFail();
        $this->assertSame('2500000.00', $feature->feature_cost);

        $this->put("/features/{$feature->id}", [
            'name' => 'Landing Page Revisi',
            'description' => 'Revisi ruang lingkup.',
            'complexity_rate_id' => $complex->id,
            'priority' => FeaturePriority::Mvp->value,
            'change_origin' => FeatureChangeOrigin::Revisi->value,
            'status' => FeatureStatus::Pengerjaan->value,
            'rules' => [
                [
                    'rule_title' => 'Validasi form',
                    'rule_detail' => 'Field email wajib valid.',
                ],
            ],
        ])->assertRedirect();

        $feature->refresh();

        $this->assertSame('Landing Page Revisi', $feature->name);
        $this->assertSame($complex->id, $feature->complexity_rate_id);
        $this->assertSame('6000000.00', $feature->feature_cost);
        $this->assertSame(FeatureStatus::Pengerjaan, $feature->status);
        $this->assertCount(1, $feature->rules);

        $latestLog = ProjectFeatureLog::latest('id')->firstOrFail();
        $this->assertNotNull($latestLog->old_value);
        $this->assertNotNull($latestLog->new_value);
        $this->assertSame('2500000.00', $latestLog->old_cost);
        $this->assertSame('6000000.00', $latestLog->new_cost);
    }

    public function test_feature_can_be_soft_deleted_and_rules_removed(): void
    {
        $feature = ProjectFeature::factory()->create(['project_id' => $this->makeProject()->id]);
        $rule = FeatureRule::factory()->create(['feature_id' => $feature->id]);

        $this->delete("/features/{$feature->id}")->assertRedirect();

        $this->assertSoftDeleted($feature);
        $this->assertDatabaseMissing('feature_rules', ['id' => $rule->id]);
    }

    public function test_feature_validation_fails_for_invalid_input(): void
    {
        $project = Project::factory()->create();

        $this->from("/projects/{$project->id}")
            ->post("/projects/{$project->id}/features", [
                'name' => '',
                'complexity_rate_id' => 999999,
                'priority' => 'tidak-ada',
                'change_origin' => 'tidak-ada',
                'status' => 'tidak-ada',
            ])
            ->assertSessionHasErrors([
                'name',
                'complexity_rate_id',
                'priority',
                'change_origin',
                'status',
            ]);
    }

    public function test_project_detail_includes_features_logs_and_estimated_cost(): void
    {
        $project = Project::factory()->create();
        $rate = ComplexityRate::factory()->create([
            'level_name' => ComplexityLevel::Sedang->value,
            'default_cost' => 3000000,
        ]);
        $feature = ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 3200000,
        ]);
        ProjectFeatureLog::create([
            'feature_id' => $feature->id,
            'old_value' => null,
            'new_value' => 'Awal',
            'old_cost' => null,
            'new_cost' => 3200000,
            'changed_by' => $this->user->id,
            'changed_at' => now(),
        ]);

        $this->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->has('features', 1)
                ->has('featureLogs', 1)
                ->where('estimatedFeatureCost', 3200000)
                ->has('complexityRates', 1)
                ->has('featurePriorities')
                ->has('featureStatuses')
                ->has('featureChangeOrigins')
                ->has('featureStoreUrl'));
    }

    public function test_proposal_project_options_include_feature_estimated_cost(): void
    {
        $project = Project::factory()->create();
        $rate = ComplexityRate::factory()->create(['default_cost' => 3000000]);
        ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 3000000,
        ]);
        ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => $rate->id,
            'feature_cost' => 4500000,
        ]);

        $this->get('/proposals')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('projects.0.id', $project->id)
                ->where('projects.0.estimated_cost', 7500000));
    }

    public function test_guest_cannot_manage_features_or_complexity_rates(): void
    {
        auth()->logout();
        $project = Project::factory()->create();
        $feature = ProjectFeature::factory()->create([
            'project_id' => $project->id,
            'complexity_rate_id' => ComplexityRate::factory()->create()->id,
        ]);
        $rate = ComplexityRate::factory()->create();

        $this->post("/projects/{$project->id}/features", [])->assertRedirect(route('login'));
        $this->put("/features/{$feature->id}", [])->assertRedirect(route('login'));
        $this->put("/settings/complexity-rates/{$rate->id}", [])->assertRedirect(route('login'));
    }

    private function makeProject(): Project
    {
        return Project::factory()->create();
    }
}
