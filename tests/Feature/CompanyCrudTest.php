<?php

namespace Tests\Feature;

use App\Enums\CompanyStatus;
use App\Enums\CompanyStatusTrigger;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\Project;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_company_index_can_be_rendered_with_row_numbers(): void
    {
        Company::factory()->count(3)->create();

        $this->get('/clients')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->has('companies.data', 3)
                ->has('sources')
                ->has('statuses')
                ->where('companies.data.0.row_number', 1)
                ->where('openCreate', false));
    }

    public function test_company_create_page_opens_index_with_dialog(): void
    {
        Source::factory()->create();

        $this->get('/clients/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->has('sources')
                ->where('openCreate', true));
    }

    public function test_company_can_be_created_with_primary_pic_and_initial_status_log(): void
    {
        $source = Source::factory()->create();

        $response = $this->post('/clients', $this->validPayload($source));

        $company = Company::firstOrFail();

        $response
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'PT Contoh Digital',
            'normalized_name' => 'pt contoh digital',
            'sector' => 'Teknologi',
            'address' => 'Jakarta',
            'phone' => '6281234567890',
            'normalized_phone' => '6281234567890',
            'email' => 'halo@contoh.test',
            'source_id' => $source->id,
            'status' => CompanyStatus::Baru->value,
        ]);

        $this->assertDatabaseHas('company_pics', [
            'company_id' => $company->id,
            'name' => 'Budi Santoso',
            'position' => 'Marketing',
            'phone' => '6281311112222',
            'email' => 'budi@contoh.test',
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('company_status_logs', [
            'company_id' => $company->id,
            'from_status' => null,
            'to_status' => CompanyStatus::Baru->value,
            'trigger_source' => CompanyStatusTrigger::InitialCreate->value,
        ]);

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_company_creation_requires_valid_fields(): void
    {
        $this->post('/clients', [])
            ->assertSessionHasErrors([
                'name',
                'sector',
                'address',
                'phone',
                'email',
                'source_id',
                'pic_name',
                'pic_position',
                'pic_phone',
                'pic_email',
            ]);

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_duplicate_company_name_must_use_another_name(): void
    {
        $source = Source::factory()->create();

        Company::factory()->create([
            'name' => 'PT Alpha',
            'normalized_name' => 'pt alpha',
            'phone' => '628111111111',
            'normalized_phone' => '628111111111',
            'email' => 'alpha@example.test',
        ]);

        $payload = $this->validPayload($source, [
            'name' => 'PT Alpha',
            'phone' => '081200000000',
            'email' => 'baru@example.test',
            'pic_email' => 'picbaru@example.test',
        ]);

        $this->post('/clients', $payload)
            ->assertSessionHasErrors('name');

        // Tidak ada bypass confirm_duplicate.
        $this->post('/clients', $payload + ['confirm_duplicate' => true])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('companies', 1);
    }

    public function test_duplicate_phone_and_email_are_rejected(): void
    {
        $source = Source::factory()->create();

        Company::factory()->create([
            'name' => 'PT Alpha',
            'normalized_name' => 'pt alpha',
            'phone' => '628111111111',
            'normalized_phone' => '628111111111',
            'email' => 'alpha@example.test',
        ]);

        $this->post('/clients', $this->validPayload($source, [
            'name' => 'PT Beta',
            'phone' => '08111111111',
            'email' => 'beta@example.test',
        ]))->assertSessionHasErrors('phone');

        $this->post('/clients', $this->validPayload($source, [
            'name' => 'PT Gamma',
            'phone' => '081299999999',
            'email' => 'alpha@example.test',
        ]))->assertSessionHasErrors('email');
    }

    public function test_duplicate_check_endpoint_validates_company_step(): void
    {
        $source = Source::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/clients/check-duplicate', $this->companyOnlyPayload($source))
            ->assertOk()
            ->assertJson(['valid' => true]);

        Company::factory()->create([
            'name' => 'PT Alpha',
            'normalized_name' => 'pt alpha',
            'phone' => '628111111111',
            'normalized_phone' => '628111111111',
            'email' => 'alpha@example.test',
        ]);

        $this->actingAs($user)
            ->postJson('/clients/check-duplicate', $this->companyOnlyPayload($source, [
                'name' => 'PT Alpha',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($user)
            ->postJson('/clients/check-duplicate', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sector', 'address']);
    }

    public function test_company_can_be_updated(): void
    {
        $source = Source::factory()->create();
        $company = Company::factory()->create([
            'name' => 'PT Lama',
            'normalized_name' => 'pt lama',
        ]);

        $this->put("/clients/{$company->id}", [
            'name' => 'PT Baru',
            'sector' => 'Retail',
            'address' => 'Bandung',
            'website' => 'https://baru.test',
            'phone' => '0812-9999-0000',
            'email' => 'baru@example.test',
            'source_id' => $source->id,
        ])->assertRedirect(route('clients.show', $company));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'PT Baru',
            'normalized_name' => 'pt baru',
            'sector' => 'Retail',
            'address' => 'Bandung',
            'phone' => '6281299990000',
            'normalized_phone' => '6281299990000',
            'source_id' => $source->id,
            'status' => CompanyStatus::Baru->value,
        ]);
    }

    public function test_update_rejects_duplicate_name(): void
    {
        $source = Source::factory()->create();
        Company::factory()->create(['name' => 'PT Alpha', 'normalized_name' => 'pt alpha']);
        $company = Company::factory()->create(['name' => 'PT Beta', 'normalized_name' => 'pt beta']);

        $this->put("/clients/{$company->id}", [
            'name' => 'PT Alpha',
            'sector' => 'Teknologi',
            'address' => 'Jakarta',
            'phone' => '081211112222',
            'email' => 'beta@example.test',
            'source_id' => $source->id,
        ])->assertSessionHasErrors('name');
    }

    public function test_company_detail_can_be_rendered(): void
    {
        $company = Company::factory()->create();
        CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        Project::factory()->create(['company_id' => $company->id]);

        $this->get("/clients/{$company->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->has('pics', 1)
                ->has('projects', 1)
                ->has('statusLogs')
                ->has('company'));
    }

    public function test_company_delete_soft_deletes_related_data(): void
    {
        $company = Company::factory()->create();
        $pic = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $project = Project::factory()->create(['company_id' => $company->id]);

        $this->delete("/clients/{$company->id}")
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted($company);
        $this->assertSoftDeleted($pic);
        $this->assertSoftDeleted($project);
        $this->assertDatabaseCount('company_status_logs', 0);
    }

    public function test_company_index_can_be_searched_and_filtered(): void
    {
        $sourceA = Source::factory()->create();
        $sourceB = Source::factory()->create();

        $alpha = Company::factory()->create([
            'name' => 'PT Alpha',
            'status' => CompanyStatus::Baru->value,
            'source_id' => $sourceA->id,
        ]);
        Company::factory()->create([
            'name' => 'PT Beta',
            'status' => CompanyStatus::FollowUp->value,
            'source_id' => $sourceB->id,
        ]);

        $this->get('/clients?q=Alpha')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->has('companies.data', 1)
                ->where('companies.data.0.id', $alpha->id));

        $this->get('/clients?status=follow_up&source_id='.$sourceB->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Index')
                ->has('companies.data', 1)
                ->where('companies.data.0.name', 'PT Beta'));
    }

    public function test_guest_cannot_access_clients(): void
    {
        auth()->logout();

        $this->get('/clients')->assertRedirect(route('login'));
        $this->post('/clients', [])->assertRedirect(route('login'));
        $this->postJson('/clients/check-duplicate', [])->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function companyOnlyPayload(Source $source, array $overrides = []): array
    {
        return array_merge([
            'name' => 'PT Contoh Digital',
            'sector' => 'Teknologi',
            'address' => 'Jakarta',
            'website' => 'https://contoh.test',
            'phone' => '0812-3456-7890',
            'email' => 'halo@contoh.test',
            'source_id' => $source->id,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(Source $source, array $overrides = []): array
    {
        return array_merge($this->companyOnlyPayload($source, $overrides), [
            'pic_name' => 'Budi Santoso',
            'pic_position' => 'Marketing',
            'pic_phone' => '0813-1111-2222',
            'pic_email' => 'budi@contoh.test',
        ], array_intersect_key($overrides, array_flip([
            'pic_name',
            'pic_position',
            'pic_phone',
            'pic_email',
        ])));
    }
}
