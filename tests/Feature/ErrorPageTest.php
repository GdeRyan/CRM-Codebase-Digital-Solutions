<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Tes ini memeriksa halaman error.
 */
class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matikan Vite.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Halaman 403 dapat dibuka.
     */
    public function test_forbidden_page_can_be_rendered(): void
    {
        $this->get('/403')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/403'));
    }

    /**
     * Halaman 404 dapat dibuka.
     */
    public function test_not_found_page_can_be_rendered(): void
    {
        $this->get('/404')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/404'));
    }

    /**
     * Route yang tidak ada memakai halaman 404 Inertia.
     */
    public function test_missing_route_renders_not_found_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page->component('Errors/404'));
    }
}
