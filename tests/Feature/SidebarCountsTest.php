<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use App\Services\System\SidebarCounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarCountsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Count badges must not reveal the numbers for sections the user has no
     * *.view permission for (a leak of data structure/volume).
     */
    public function test_counts_are_gated_by_view_permission(): void
    {
        $actor = $this->actingAsUserWith(['users.view']); // view users only

        $response = $this->get(route('admin.users.index'))->assertOk();

        // Sections without *.view are not listed at all; the dashboard has no counter.
        $this->assertSame(['Главная' => null, 'Пользователи' => (string) User::count()], $this->sidebarBadges($response));

        $counts = app(SidebarCounts::class)->for($actor);
        $this->assertNotNull($counts['users']);
        $this->assertNull($counts['roles']);
        $this->assertNull($counts['permissions']);
        $this->assertNull($counts['media']);
    }

    public function test_admin_sees_all_counts(): void
    {
        $admin = $this->actingAsAdmin();

        $badges = $this->sidebarBadges($this->get(route('admin.users.index'))->assertOk());

        $this->assertSame((string) User::count(), $badges['Пользователи']);
        $this->assertSame((string) Role::count(), $badges['Роли']);
        $this->assertSame(['users', 'roles', 'permissions', 'media'], array_keys(app(SidebarCounts::class)->for($admin)));
    }

    public function test_media_count_is_visible_only_with_media_view_permission(): void
    {
        Media::factory()->create();
        $this->actingAsUserWith(['media.view']);

        $response = $this->get(route('admin.media.index'))->assertOk();

        $this->assertSame(['Главная' => null, 'Медиатека' => '1'], $this->sidebarBadges($response));
    }
}
