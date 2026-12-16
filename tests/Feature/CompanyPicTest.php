<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyPicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_first_pic_becomes_primary(): void
    {
        $company = Company::factory()->create();

        $this->post("/clients/{$company->id}/pics", $this->payload([
            'name' => 'Rina',
            'is_primary' => false,
        ]))->assertRedirect();

        $pic = CompanyPic::firstOrFail();

        $this->assertTrue($pic->is_primary);
        $this->assertTrue($pic->is_active);
        $this->assertSame('6281212345678', $pic->phone);
    }

    public function test_primary_pic_remains_unique_when_adding_and_switching(): void
    {
        $company = Company::factory()->create();
        $first = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $second = CompanyPic::factory()->create(['company_id' => $company->id]);

        $this->patch("/pics/{$second->id}/primary")->assertRedirect();

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertSame(1, CompanyPic::where('company_id', $company->id)->where('is_primary', true)->count());
    }

    public function test_adding_new_primary_demotes_previous_primary(): void
    {
        $company = Company::factory()->create();
        $first = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);

        $this->post("/clients/{$company->id}/pics", $this->payload([
            'name' => 'Dedi',
            'is_primary' => true,
        ]))->assertRedirect();

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue(CompanyPic::where('name', 'Dedi')->firstOrFail()->is_primary);
    }

    public function test_pic_can_be_updated(): void
    {
        $pic = CompanyPic::factory()->primary()->create();

        $this->put("/pics/{$pic->id}", $this->payload([
            'name' => 'Nama Baru',
            'position' => 'Direktur',
            'email' => 'baru@example.test',
        ]))->assertRedirect();

        $pic->refresh();

        $this->assertSame('Nama Baru', $pic->name);
        $this->assertSame('Direktur', $pic->position);
        $this->assertSame('baru@example.test', $pic->email);
        $this->assertTrue($pic->is_primary);
    }

    public function test_deleting_primary_pic_promotes_next_active_pic(): void
    {
        $company = Company::factory()->create();
        $primary = CompanyPic::factory()->primary()->create(['company_id' => $company->id]);
        $next = CompanyPic::factory()->create(['company_id' => $company->id]);

        $this->delete("/pics/{$primary->id}")->assertRedirect();

        $this->assertSoftDeleted($primary);
        $this->assertTrue($next->fresh()->is_primary);
    }

    public function test_pic_validation_and_guest_protection(): void
    {
        $company = Company::factory()->create();

        $this->post("/clients/{$company->id}/pics", [])
            ->assertSessionHasErrors(['name', 'position', 'phone', 'email']);

        auth()->logout();

        $this->post("/clients/{$company->id}/pics", $this->payload())
            ->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi',
            'position' => 'Manager',
            'phone' => '0812-1234-5678',
            'email' => 'budi@example.test',
            'is_primary' => false,
            'is_active' => true,
        ], $overrides);
    }
}
