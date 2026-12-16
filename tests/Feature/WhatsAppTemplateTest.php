<?php

namespace Tests\Feature;

use App\Enums\WhatsAppTemplateCategory;
use App\Models\Company;
use App\Models\CompanyPic;
use App\Models\User;
use App\Models\WhatsAppTemplate;
use Database\Seeders\WhatsAppTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WhatsAppTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_settings_whatsapp_templates_tab_can_be_rendered(): void
    {
        $template = WhatsAppTemplate::factory()->create([
            'name' => 'Follow Up Klien',
            'category' => WhatsAppTemplateCategory::FollowUp->value,
            'message' => 'Halo {pic}, terkait {project}.',
        ]);

        $this->get('/settings?tab=whatsapp-templates')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->where('tab', 'whatsapp-templates')
                ->has('whatsAppTemplates', 1)
                ->where('whatsAppTemplates.0.id', $template->id)
                ->has('whatsAppCategories', 6)
                ->where('whatsAppTemplateStoreUrl', route('whatsapp-templates.store')));
    }

    public function test_whatsapp_template_can_be_created_updated_and_deleted(): void
    {
        $this->post('/settings/whatsapp-templates', [
            'name' => 'Pengingat Termin',
            'category' => WhatsAppTemplateCategory::Payment->value,
            'message' => 'Halo {pic}, pembayaran {amount} untuk {project} segera jatuh tempo.',
            'sort_order' => 3,
            'is_active' => true,
        ])->assertRedirect(route('settings.index', ['tab' => 'whatsapp-templates']));

        $template = WhatsAppTemplate::query()->firstOrFail();
        $this->assertSame('Pengingat Termin', $template->name);
        $this->assertSame(WhatsAppTemplateCategory::Payment, $template->category);
        $this->assertTrue($template->is_active);

        $this->put("/settings/whatsapp-templates/{$template->id}", [
            'name' => 'Pengingat Termin Revisi',
            'category' => WhatsAppTemplateCategory::Contract->value,
            'message' => 'Halo {pic}, kontrak {contract_number} menunggu persetujuan.',
            'sort_order' => 4,
            'is_active' => false,
        ])->assertRedirect(route('settings.index', ['tab' => 'whatsapp-templates']));

        $template->refresh();
        $this->assertSame('Pengingat Termin Revisi', $template->name);
        $this->assertSame(WhatsAppTemplateCategory::Contract, $template->category);
        $this->assertFalse($template->is_active);
        $this->assertSame(4, $template->sort_order);

        $this->delete("/settings/whatsapp-templates/{$template->id}")
            ->assertRedirect(route('settings.index', ['tab' => 'whatsapp-templates']));

        $this->assertDatabaseMissing('whatsapp_templates', ['id' => $template->id]);
    }

    public function test_whatsapp_template_validates_unique_name_and_required_fields(): void
    {
        WhatsAppTemplate::factory()->create(['name' => 'Template Ada']);

        $this->post('/settings/whatsapp-templates', [
            'name' => 'Template Ada',
            'category' => 'invalid',
            'message' => '',
            'sort_order' => -1,
        ])->assertSessionHasErrors(['name', 'category', 'message', 'sort_order']);

        $this->assertDatabaseCount('whatsapp_templates', 1);
    }

    public function test_shared_whatsapp_templates_only_include_active_templates_in_order(): void
    {
        $second = WhatsAppTemplate::factory()->create([
            'name' => 'Kedua',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $first = WhatsAppTemplate::factory()->create([
            'name' => 'Pertama',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        WhatsAppTemplate::factory()->create([
            'name' => 'Nonaktif',
            'sort_order' => 0,
            'is_active' => false,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('whatsAppTemplates', 2)
                ->where('whatsAppTemplates.0.id', $first->id)
                ->where('whatsAppTemplates.1.id', $second->id));
    }

    public function test_default_whatsapp_templates_seeder_populates_templates(): void
    {
        $this->seed(WhatsAppTemplateSeeder::class);

        $this->assertSame(6, WhatsAppTemplate::query()->count());
        $this->assertDatabaseHas('whatsapp_templates', [
            'name' => 'Follow Up Meeting',
            'category' => WhatsAppTemplateCategory::FollowUp->value,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('whatsapp_templates', [
            'name' => 'Check-in Retensi',
            'category' => WhatsAppTemplateCategory::Retention->value,
        ]);
    }

    public function test_whatsapp_templates_shared_for_follow_up_and_client_pages(): void
    {
        WhatsAppTemplate::factory()->create(['name' => 'Sapaan', 'is_active' => true]);
        $company = Company::factory()->create(['name' => 'PT WhatsApp']);
        CompanyPic::factory()->primary()->create([
            'company_id' => $company->id,
            'name' => 'Rina',
            'phone' => '628123456789',
        ]);

        $this->get("/clients/{$company->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->has('whatsAppTemplates', 1)
                ->where('whatsAppTemplates.0.name', 'Sapaan'));
    }

    public function test_guest_cannot_manage_whatsapp_templates(): void
    {
        $template = WhatsAppTemplate::factory()->create();
        auth()->logout();

        $this->post('/settings/whatsapp-templates', [])->assertRedirect(route('login'));
        $this->put("/settings/whatsapp-templates/{$template->id}", [])->assertRedirect(route('login'));
        $this->delete("/settings/whatsapp-templates/{$template->id}")->assertRedirect(route('login'));
    }
}
