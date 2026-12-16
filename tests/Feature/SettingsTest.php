<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tes ini memeriksa pengaturan, profil, password, dan sumber klien.
 */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pengguna login.
     */
    private User $user;

    /**
     * Siapkan pengguna.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->user = User::factory()->create([
            'password' => 'password',
        ]);
        $this->actingAs($this->user);
    }

    /**
     * Halaman pengaturan dapat dibuka.
     */
    public function test_settings_page_can_be_rendered(): void
    {
        $this->get('/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->has('user')
                ->has('sources')
                ->where('tab', 'profile')
                ->has('locales')
                ->has('themes'));
    }

    /**
     * Profil dapat diperbarui.
     */
    public function test_profile_can_be_updated(): void
    {
        $this->put('/settings/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
        ])->assertRedirect(route('settings.index', ['tab' => 'profile']));

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
        ]);
    }

    /**
     * Email profil harus unik.
     */
    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'dipakai@example.test']);

        $this->put('/settings/profile', [
            'name' => 'Nama Baru',
            'email' => 'dipakai@example.test',
        ])->assertSessionHasErrors('email');
    }

    /**
     * Password dapat diperbarui dengan password lama yang benar.
     */
    public function test_password_can_be_updated(): void
    {
        $this->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect(route('settings.index', ['tab' => 'password']));

        $this->assertTrue(Hash::check('password-baru', $this->user->fresh()->password));
    }

    /**
     * Password lama yang salah ditolak.
     */
    public function test_password_update_rejects_wrong_current_password(): void
    {
        $this->put('/settings/password', [
            'current_password' => 'salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    /**
     * Preferensi bahasa dan tema dapat diperbarui.
     */
    public function test_preferences_can_be_updated(): void
    {
        $this->put('/settings/preferences', [
            'locale' => 'en',
            'theme' => 'light',
        ])->assertRedirect(route('settings.index', ['tab' => 'preferences']))
            ->assertSessionHas('locale', 'en');

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'locale' => 'en',
            'theme' => 'light',
        ]);
    }

    /**
     * Sumber baru dapat dibuat.
     */
    public function test_source_can_be_created(): void
    {
        $this->post('/settings/sources', [
            'name' => 'Webinar',
            'sort_order' => 7,
            'is_active' => true,
        ])->assertRedirect(route('settings.index', ['tab' => 'sources']));

        $this->assertDatabaseHas('sources', [
            'name' => 'Webinar',
            'sort_order' => 7,
            'is_active' => true,
        ]);
    }

    /**
     * Sumber dapat diperbarui dan dinonaktifkan.
     */
    public function test_source_can_be_updated_and_deactivated(): void
    {
        $source = Source::factory()->create([
            'name' => 'WhatsApp',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->put("/settings/sources/{$source->id}", [
            'name' => 'WhatsApp Bisnis',
            'sort_order' => 2,
            'is_active' => false,
        ])->assertRedirect(route('settings.index', ['tab' => 'sources']));

        $this->assertDatabaseHas('sources', [
            'id' => $source->id,
            'name' => 'WhatsApp Bisnis',
            'sort_order' => 2,
            'is_active' => false,
        ]);
    }

    /**
     * Sumber yang belum dipakai dapat dihapus.
     */
    public function test_unused_source_can_be_deleted(): void
    {
        $source = Source::factory()->create();

        $this->delete("/settings/sources/{$source->id}")
            ->assertRedirect(route('settings.index', ['tab' => 'sources']));

        $this->assertDatabaseMissing('sources', ['id' => $source->id]);
    }

    /**
     * Sumber yang dipakai perusahaan tidak dapat dihapus permanen.
     */
    public function test_used_source_cannot_be_deleted(): void
    {
        $source = Source::factory()->create();
        Company::factory()->create(['source_id' => $source->id]);

        $this->delete("/settings/sources/{$source->id}")
            ->assertSessionHasErrors('source');

        $this->assertDatabaseHas('sources', ['id' => $source->id]);
    }

    /**
     * Tamu tidak boleh membuka pengaturan.
     */
    public function test_guest_cannot_access_settings(): void
    {
        auth()->logout();

        $this->get('/settings')->assertRedirect(route('login'));
    }
}
