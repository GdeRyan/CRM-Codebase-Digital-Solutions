<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PipelineTest extends TestCase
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

    public function test_pipeline_page_can_be_rendered(): void
    {
        Company::factory()->create(['status' => CompanyStatus::Baru->value]);
        Company::factory()->create(['status' => CompanyStatus::Aktif->value]);

        $this->get('/pipeline')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pipeline/Index')
                ->has('companies', 2)
                ->has('statuses', 5)
                ->has('sources'));
    }

    public function test_pipeline_can_be_searched_and_filtered_by_source(): void
    {
        $sourceA = Source::factory()->create();
        $sourceB = Source::factory()->create();

        $alpha = Company::factory()->create([
            'name' => 'PT Alpha',
            'source_id' => $sourceA->id,
        ]);
        Company::factory()->create([
            'name' => 'PT Beta',
            'source_id' => $sourceB->id,
        ]);

        $this->get('/pipeline?q=Alpha')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('companies', 1)
                ->where('companies.0.id', $alpha->id));

        $this->get('/pipeline?source_id='.$sourceB->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('companies', 1)
                ->where('companies.0.name', 'PT Beta'));
    }

    public function test_manual_forward_step_is_allowed_without_reason(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Baru->value]);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::FollowUp->value,
                'reason' => '',
            ])
            ->assertRedirect('/pipeline')
            ->assertSessionHas('success');

        $this->assertSame(CompanyStatus::FollowUp, $company->fresh()->status);

        $log = $company->statusLogs()->firstOrFail();

        $this->assertSame(CompanyStatus::Baru, $log->from_status);
        $this->assertSame(CompanyStatus::FollowUp, $log->to_status);
        $this->assertSame(CompanyStatusTrigger::Manual, $log->trigger_source);
        $this->assertNull($log->reason);
        $this->assertSame($this->user->id, $log->changed_by);
    }

    public function test_skipping_forward_requires_reason(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Baru->value]);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::Proposal->value,
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CompanyStatus::Baru, $company->fresh()->status);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::Proposal->value,
                'reason' => 'Klien sudah menerima proposal dan menyetujui ruang lingkup.',
            ])
            ->assertRedirect('/pipeline');

        $this->assertSame(CompanyStatus::Proposal, $company->fresh()->status);
        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'from_status' => CompanyStatus::Baru->value,
            'to_status' => CompanyStatus::Proposal->value,
            'trigger_source' => CompanyStatusTrigger::Manual->value,
            'reason' => 'Klien sudah menerima proposal dan menyetujui ruang lingkup.',
        ]);
    }

    public function test_moving_backward_requires_reason(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Proposal->value]);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::FollowUp->value,
                'reason' => 'pendek',
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CompanyStatus::Proposal, $company->fresh()->status);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::FollowUp->value,
                'reason' => 'Klien meminta negosiasi ulang harga dan ruang lingkup.',
            ])
            ->assertRedirect('/pipeline');

        $this->assertSame(CompanyStatus::FollowUp, $company->fresh()->status);
        $log = $company->statusLogs()->firstOrFail();
        $this->assertSame(CompanyStatus::Proposal, $log->from_status);
        $this->assertSame(CompanyStatus::FollowUp, $log->to_status);
    }

    public function test_same_status_is_rejected(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Aktif->value]);

        $this->from('/pipeline')
            ->patch("/clients/{$company->id}/status", [
                'status' => CompanyStatus::Aktif->value,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(CompanyStatus::Aktif, $company->fresh()->status);
    }

    public function test_client_detail_exposes_status_change_dialog_data(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Aktif->value]);

        $this->get("/clients/{$company->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->has('statuses', 5)
                ->has('statusUpdateUrl'));
    }

    public function test_guest_cannot_access_pipeline_or_change_status(): void
    {
        auth()->logout();
        $company = Company::factory()->create();

        $this->get('/pipeline')->assertRedirect(route('login'));
        $this->patch("/clients/{$company->id}/status", [
            'status' => CompanyStatus::FollowUp->value,
        ])->assertRedirect(route('login'));
    }
}
