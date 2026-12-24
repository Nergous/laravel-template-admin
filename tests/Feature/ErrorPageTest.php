<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * When debug is off (as in production), an access denial in the admin should
     * return the styled admin error page rather than the default Symfony screen.
     */
    public function test_forbidden_renders_admin_error_page_when_debug_off(): void
    {
        config(['app.debug' => false]);
        $this->actingAsUserWith([]); // no permissions → 403 on the section

        $this->get(route('admin.users.index'))
            ->assertStatus(403)
            ->assertViewIs('admin.error')
            ->assertViewHas('status', 403)
            ->assertSee('Доступ запрещён');
    }

    /**
     * JSON requests (e.g. global search/polling) must NOT be swapped for an
     * HTML error page — the API client expects JSON.
     */
    public function test_json_request_keeps_json_error_when_debug_off(): void
    {
        config(['app.debug' => false]);
        $this->actingAsUserWith([]);

        $this->getJson(route('admin.users.index'))
            ->assertStatus(403)
            ->assertJsonStructure(['message']);
    }
}
