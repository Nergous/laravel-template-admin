<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertViewHas('stats')
            ->assertViewHas('recentActivity')
            ->assertViewMissing('roleDistribution')
            ->assertViewMissing('content')
            ->assertViewMissing('system');
    }

    public function test_stats_are_gated_by_section_permissions(): void
    {
        $this->actingAsUserWith([]);

        $this->assertSame([], $this->get('/admin')->assertOk()->viewData('stats'));

        $this->actingAsUserWith(['media.view']);

        $response = $this->get('/admin')->assertSee('Медиафайлы')->assertDontSee('Входы за 24 ч');
        $stats = $response->viewData('stats');
        $this->assertArrayHasKey('media', $stats);
        $this->assertArrayNotHasKey('users', $stats);
        $this->assertArrayNotHasKey('logins', $stats);
    }

    public function test_dashboard_hides_recent_activity_without_permission(): void
    {
        $this->actingAsUserWith([]);

        ActivityLog::create([
            'action' => 'created',
            'subject_type' => User::class,
            'subject_id' => 1,
            'subject_label' => 'Аудируемый',
            'created_at' => now(),
        ]);

        $response = $this->get('/admin')->assertOk()->assertDontSee('Аудируемый');
        $this->assertCount(0, $response->viewData('recentActivity'));
    }

    public function test_dashboard_shows_recent_activity_with_permission(): void
    {
        $this->actingAsUserWith(['activity-log.view']);

        ActivityLog::query()->delete();
        ActivityLog::create([
            'action' => 'created',
            'subject_type' => User::class,
            'subject_id' => 1,
            'subject_label' => 'Аудируемый',
            'created_at' => now(),
        ]);

        $response = $this->get('/admin')->assertOk()->assertSee('Аудируемый');
        $this->assertCount(1, $response->viewData('recentActivity'));
    }

    public function test_sidebar_counts_are_shared_and_cached(): void
    {
        $this->actingAsAdmin();
        User::factory()->count(2)->create();
        Media::create(['filename' => 'media/x.webp']);

        $badges = $this->sidebarBadges($this->get('/admin')->assertOk());

        $this->assertSame((string) User::count(), $badges['Пользователи']);
        $this->assertSame((string) Role::count(), $badges['Роли']);
        $this->assertSame((string) Permission::count(), $badges['Разрешения']);
        $this->assertSame((string) Media::count(), $badges['Медиатека']);

        $this->assertTrue(Cache::has('admin.sidebar-counts.v3'));
    }

    public function test_kpis_include_blocked_users_and_logins(): void
    {
        $this->actingAsUserWith(['users.view', 'activity-log.view']);
        User::factory()->create(['is_active' => false]);
        ActivityLog::query()->delete();
        ActivityLog::create(['action' => 'login', 'created_at' => now()->subHour()]);
        ActivityLog::create(['action' => 'login', 'created_at' => now()->subDays(2)]);
        ActivityLog::create(['action' => 'login_failed', 'created_at' => now()->subHour()]);

        $response = $this->get('/admin')
            ->assertSee('1 заблокировано')
            ->assertSee('1 неудачных за 24 ч')
            ->assertSee('Входы за 7 дней: 0, 0, 0, 0, 1, 0, 1');
        $stats = $response->viewData('stats');

        $this->assertSame('1 заблокировано', $stats['users']['sub']);
        $this->assertSame(1, $stats['logins']['value']);
        $this->assertSame('1 неудачных за 24 ч', $stats['logins']['sub']);
        $this->assertSame([0, 0, 0, 0, 1, 0, 1], $stats['logins']['spark']);
    }

    public function test_attention_is_empty_without_permissions(): void
    {
        config(['backup.path' => $this->emptyBackupDir()]);
        $this->actingAsUserWith([]);

        $response = $this->get('/admin')->assertDontSee('Требует внимания');
        $this->assertSame([], $response->viewData('attention'));
    }

    public function test_attention_lists_a_missing_backup(): void
    {
        config(['backup.path' => $this->emptyBackupDir()]);
        $this->actingAsUserWith(['backups.view']);

        $response = $this->get('/admin')->assertSee('Требует внимания')->assertSee('нет ни одной');
        $attention = $response->viewData('attention');

        $this->assertCount(1, $attention);
        $this->assertSame('backup', $attention[0]['key']);
        $this->assertSame('нет ни одной', $attention[0]['value']);
        $this->assertSame(route('admin.backups.index'), $attention[0]['url']);
    }

    public function test_attention_skips_a_fresh_backup(): void
    {
        $dir = $this->emptyBackupDir();
        File::put($dir.'/db-'.now()->format('Ymd-His').'.sql', '-- dump');
        config(['backup.path' => $dir]);
        $this->actingAsUserWith(['backups.view']);

        $response = $this->get('/admin')->assertDontSee('Требует внимания');
        $this->assertSame([], $response->viewData('attention'));
    }

    public function test_media_card_reports_images_without_alt(): void
    {
        $this->actingAsUserWith(['media.view']);
        Media::create(['filename' => 'media/a.webp', 'type' => 'image', 'alt' => '']);
        Media::create(['filename' => 'media/b.webp', 'type' => 'image', 'alt' => 'Описание']);

        $response = $this->get('/admin')->assertSee(route('admin.media.index', ['usage' => 'no_alt']));
        $this->assertSame(1, $response->viewData('stats')['media']['no_alt']);
    }

    private function emptyBackupDir(): string
    {
        $dir = storage_path('framework/testing/dashboard-backups-'.uniqid());
        File::ensureDirectoryExists($dir);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($dir));

        return $dir;
    }
}
