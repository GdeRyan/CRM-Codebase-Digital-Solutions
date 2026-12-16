<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Enums\ProjectOutcome;
use App\Enums\ProposalStatus;
use App\Models\Company;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProposalTest extends TestCase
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

    public function test_proposal_index_can_be_rendered(): void
    {
        Proposal::factory()->create();

        $this->get('/proposals')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Proposals/Index')
                ->has('proposals.data', 1)
                ->has('statuses', 5)
                ->has('projects')
                ->where('openCreate', false));
    }

    public function test_proposal_create_route_redirects_to_index_dialog(): void
    {
        $this->get('/proposals/create')
            ->assertRedirect(route('proposals.index', ['create' => 1]));
    }

    public function test_proposal_versions_and_file_upload_are_created(): void
    {
        Storage::fake('local');

        $project = Project::factory()->create();

        $this->post('/proposals', [
            'project_id' => $project->id,
            'snapshot_total_cost' => 15000000,
            'revision_notes' => 'Versi awal proposal.',
            'file' => UploadedFile::fake()->create('proposal-v1.pdf', 120, 'application/pdf'),
        ])->assertRedirect(route('proposals.index', ['project_id' => $project->id]));

        $first = Proposal::firstOrFail();

        $this->assertSame('v1.0', $first->version_label);
        $this->assertSame(ProposalStatus::Draft, $first->status);
        $this->assertFalse($first->is_approved);
        $this->assertSame('15000000.00', $first->snapshot_total_cost);
        $this->assertSame($this->user->id, $first->uploaded_by);
        $this->assertNotNull($first->file_url);
        Storage::disk('local')->assertExists($first->file_url);

        $this->get(route('proposals.file', $first))->assertOk();

        $this->post('/proposals', [
            'project_id' => $project->id,
            'snapshot_total_cost' => 14000000,
        ])->assertRedirect();

        $second = Proposal::latest('id')->firstOrFail();
        $this->assertSame('v1.1', $second->version_label);
    }

    public function test_proposal_creation_validation(): void
    {
        $this->from('/proposals')->post('/proposals', [])
            ->assertSessionHasErrors('project_id');

        $project = Project::factory()->create();

        $this->post('/proposals', [
            'project_id' => $project->id,
            'snapshot_total_cost' => -10,
            'file' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors(['snapshot_total_cost', 'file']);
    }

    public function test_proposal_metadata_and_file_can_be_updated(): void
    {
        Storage::fake('local');

        $proposal = Proposal::factory()->create([
            'status' => ProposalStatus::Draft->value,
            'snapshot_total_cost' => 10000000,
        ]);

        $this->put("/proposals/{$proposal->id}", [
            'snapshot_total_cost' => 12500000,
            'revision_notes' => 'Harga disesuaikan dengan kebutuhan klien.',
            'file' => UploadedFile::fake()->create('proposal-revisi.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $proposal->refresh();

        $this->assertSame('12500000.00', $proposal->snapshot_total_cost);
        $this->assertSame('Harga disesuaikan dengan kebutuhan klien.', $proposal->revision_notes);
        $this->assertNotNull($proposal->file_url);
        Storage::disk('local')->assertExists($proposal->file_url);
    }

    public function test_sending_proposal_moves_company_status_to_proposal(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::FollowUp->value]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'status' => ProposalStatus::Draft->value,
        ]);

        $this->from('/proposals')
            ->patch("/proposals/{$proposal->id}/status", [
                'status' => ProposalStatus::Sent->value,
            ])
            ->assertRedirect('/proposals');

        $this->assertSame(ProposalStatus::Sent, $proposal->fresh()->status);
        $this->assertSame(CompanyStatus::Proposal, $company->fresh()->status);

        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'from_status' => CompanyStatus::FollowUp->value,
            'to_status' => CompanyStatus::Proposal->value,
            'trigger_source' => CompanyStatusTrigger::ProposalSent->value,
        ]);
    }

    public function test_approving_proposal_marks_project_deal(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Proposal->value]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'status' => ProposalStatus::Sent->value,
        ]);

        $this->patch("/proposals/{$proposal->id}/status", [
            'status' => ProposalStatus::Approved->value,
        ])->assertRedirect();

        $proposal->refresh();
        $project->refresh();

        $this->assertTrue($proposal->is_approved);
        $this->assertSame(ProposalStatus::Approved, $proposal->status);
        $this->assertSame(ProjectOutcome::Deal, $project->final_outcome);
        $this->assertNotNull($project->decided_at);
    }

    public function test_revision_and_rejection_require_notes_and_update_side_effects(): void
    {
        $company = Company::factory()->create(['status' => CompanyStatus::Proposal->value]);
        $project = Project::factory()->create(['company_id' => $company->id]);
        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'status' => ProposalStatus::Sent->value,
        ]);

        $this->from('/proposals')
            ->patch("/proposals/{$proposal->id}/status", [
                'status' => ProposalStatus::Revision->value,
                'revision_notes' => '',
            ])
            ->assertSessionHasErrors('revision_notes');

        $this->patch("/proposals/{$proposal->id}/status", [
            'status' => ProposalStatus::Revision->value,
            'revision_notes' => 'Klien meminta penyesuaian ruang lingkup fitur.',
        ])->assertRedirect();

        $this->assertSame(ProposalStatus::Revision, $proposal->fresh()->status);
        $this->assertSame(CompanyStatus::FollowUp, $company->fresh()->status);

        $this->from('/proposals')
            ->patch("/proposals/{$proposal->id}/status", [
                'status' => ProposalStatus::Rejected->value,
                'revision_notes' => '',
            ])
            ->assertSessionHasErrors('revision_notes');

        $this->patch("/proposals/{$proposal->id}/status", [
            'status' => ProposalStatus::Rejected->value,
            'revision_notes' => 'Anggaran klien belum tersedia.',
        ])->assertRedirect();

        $proposal->refresh();
        $project->refresh();

        $this->assertSame(ProposalStatus::Rejected, $proposal->status);
        $this->assertFalse($proposal->is_approved);
        $this->assertSame(ProjectOutcome::Batal, $project->final_outcome);
        $this->assertSame('Anggaran klien belum tersedia.', $project->outcome_reason);
    }

    public function test_same_proposal_status_is_rejected(): void
    {
        $proposal = Proposal::factory()->create([
            'status' => ProposalStatus::Draft->value,
        ]);

        $this->from('/proposals')
            ->patch("/proposals/{$proposal->id}/status", [
                'status' => ProposalStatus::Draft->value,
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_proposal_can_be_soft_deleted(): void
    {
        $proposal = Proposal::factory()->create();

        $this->delete("/proposals/{$proposal->id}")->assertRedirect();

        $this->assertSoftDeleted($proposal);
    }

    public function test_project_detail_includes_proposals(): void
    {
        $company = Company::factory()->create();
        $project = Project::factory()->create(['company_id' => $company->id]);
        Proposal::factory()->create(['project_id' => $project->id]);

        $this->get("/projects/{$project->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Projects/Show')
                ->has('proposals', 1)
                ->has('proposalIndexUrl'));
    }

    public function test_proposal_index_can_be_filtered(): void
    {
        $companyA = Company::factory()->create(['name' => 'PT Alpha']);
        $companyB = Company::factory()->create(['name' => 'PT Beta']);
        $projectA = Project::factory()->create(['company_id' => $companyA->id, 'name' => 'Website Alpha']);
        $projectB = Project::factory()->create(['company_id' => $companyB->id, 'name' => 'Aplikasi Beta']);

        Proposal::factory()->create([
            'project_id' => $projectA->id,
            'status' => ProposalStatus::Sent->value,
        ]);
        $approved = Proposal::factory()->create([
            'project_id' => $projectB->id,
            'status' => ProposalStatus::Approved->value,
        ]);

        $this->get('/proposals?status=approved')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('proposals.data', 1)
                ->where('proposals.data.0.id', $approved->id));

        $this->get('/proposals?q=Beta')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('proposals.data', 1));
    }

    public function test_guest_cannot_access_proposals(): void
    {
        auth()->logout();

        $this->get('/proposals')->assertRedirect(route('login'));
        $this->post('/proposals', [])->assertRedirect(route('login'));
    }
}
