<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_page(): void
    {
        Permission::findOrCreate('activity-log.view', 'web');
        $user = User::factory()->create();
        $user->givePermissionTo('activity-log.view');

        $this->actingAs($user)
            ->get('/admin/activity-log')
            ->assertOk()
            ->assertViewIs('admin.activity-log.index')
            ->assertViewHas('logs', fn ($logs) => $logs instanceof LengthAwarePaginator);
    }

    public function test_clear_forbidden_without_delete_permission(): void
    {
        // Has the view permission but not the clear one: granularity of view != delete.
        $this->actingAsUserWith(['activity-log.view']);

        $log = ActivityLog::create([
            'action' => 'created',
            'subject_type' => User::class,
            'subject_id' => 1,
            'created_at' => now()->subDays(10),
        ]);

        $this->delete(route('admin.activity-log.clear'), ['before' => now()->toDateString()])
            ->assertForbidden();

        // The request is rejected — the old record stays in place.
        $this->assertDatabaseHas('activity_log', ['id' => $log->id]);
    }

    public function test_clear_requires_a_date(): void
    {
        $this->actingAsAdmin();

        $this->from(route('admin.activity-log.index'))
            ->delete(route('admin.activity-log.clear'), [])
            ->assertSessionHasErrors('before');
    }

    public function test_clear_deletes_events_before_date_keeps_newer(): void
    {
        $this->actingAsAdmin();

        $old = ActivityLog::create([
            'action' => 'created',
            'subject_type' => User::class,
            'subject_id' => 1,
            'created_at' => now()->subDays(10),
        ]);
        $recent = ActivityLog::create([
            'action' => 'updated',
            'subject_type' => User::class,
            'subject_id' => 1,
            'created_at' => now()->subDay(),
        ]);

        $this->from(route('admin.activity-log.index'))
            ->delete(route('admin.activity-log.clear'), [
                'before' => now()->subDays(5)->toDateString(),
            ])
            ->assertRedirect(route('admin.activity-log.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('activity_log', ['id' => $old->id]);
        $this->assertDatabaseHas('activity_log', ['id' => $recent->id]);
    }
}
