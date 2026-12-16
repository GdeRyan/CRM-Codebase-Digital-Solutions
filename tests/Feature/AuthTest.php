<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tes ini memeriksa autentikasi dasar.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matikan Vite saat pengujian.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Tamu diarahkan ke halaman login.
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    /**
     * Halaman login dapat dibuka.
     */
    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    /**
     * Pengguna valid dapat login.
     */
    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.test',
            'password' => 'password',
            'remember' => false,
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $response->assertSessionHas('toast');
    }

    /**
     * Password salah ditolak.
     */
    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@example.test',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /**
     * Pengguna dapat logout.
     */
    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $response->assertSessionHas('toast');
    }

    /**
     * Kredensial kosong ditolak dan pengguna tetap tamu.
     */
    public function test_login_with_empty_credentials_is_rejected(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => '',
            'password' => '',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    /**
     * Dashboard dapat dibuka pengguna login.
     */
    public function test_dashboard_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('stats')
                ->has('companyStatuses')
                ->has('followUpsToday')
                ->has('followUpsOverdue')
                ->has('activity'));
    }

    /**
     * Percobaan login berlebih mendapat respons 429.
     */
    public function test_login_is_rate_limited_with_429(): void
    {
        $email = 'rate-limit@example.test';

        RateLimiter::clear($email.'|127.0.0.1');

        User::factory()->create([
            'email' => $email,
            'password' => 'password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'password-salah',
            ]);
        }

        $this->post('/login', [
            'email' => $email,
            'password' => 'password-salah',
        ])->assertStatus(429);
    }

    /**
     * Bahasa dapat diubah dari halaman login.
     */
    public function test_locale_can_be_changed(): void
    {
        $response = $this->from('/login')->post('/locale', [
            'locale' => 'en',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('locale', 'en');
    }
}
