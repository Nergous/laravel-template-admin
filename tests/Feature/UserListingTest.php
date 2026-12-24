<?php

namespace Tests\Feature;

use App\Events\ActivityOccurred;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\System\ActivityRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The users list and what hangs off it: filters, sorting, bulk status,
 * CSV export, the trash, and the user page.
 */
class UserListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_query_count_does_not_grow_with_the_number_of_rows(): void
    {
        $this->seedRolesAndPermissions();
        $this->actingAsUserWith(['users.view', 'users.edit']);
        $role = Role::create(['name' => 'editor', 'guard_name' => 'web']);
        $role->givePermissionTo('users.view');

        $this->createUsersWithRole($role, 2);
        $this->get(route('admin.users.index'))->assertOk();
        $few = $this->countQueries(fn () => $this->get(route('admin.users.index'))->assertOk());

        $this->createUsersWithRole($role, 7);
        $many = $this->countQueries(fn () => $this->get(route('admin.users.index'))->assertOk());

        $this->assertSame($few, $many);
    }

    public function test_index_hides_permission_relations_and_flags_manageable_rows(): void
    {
        $this->seedRolesAndPermissions();
        $actor = $this->actingAsUserWith(['users.view', 'users.edit']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $plain = User::factory()->create();

        $response = $this->get(route('admin.users.index', ['sort' => 'id', 'direction' => 'asc']))
            ->assertOk()
            ->assertViewIs('admin.users.index')
            // Permissions of the listed users and roles are not on the page.
            ->assertDontSee('settings.edit')
            ->assertDontSee('backups.download');

        $this->assertSame(
            [$actor->id, $admin->id, $plain->id],
            collect($response->viewData('users')->items())->pluck('id')->all(),
        );

        $editLinks = fn (User $user) => $this->htmlValues($response, sprintf('//table//a[@href="%s"]', route('admin.users.edit', $user)));
        $this->assertCount(1, $editLinks($actor));
        $this->assertCount(0, $editLinks($admin));
        $this->assertCount(1, $editLinks($plain));
    }

    public function test_index_filters_by_status(): void
    {
        $this->actingAsAdmin();
        $blocked = User::factory()->create(['name' => 'Blocked', 'is_active' => false]);
        User::factory()->create(['name' => 'Active']);

        $response = $this->get(route('admin.users.index', ['status' => 'blocked']))->assertOk();
        $this->assertSame([$blocked->id], collect($response->viewData('users')->items())->pluck('id')->all());
        $this->assertSame(['blocked'], $this->htmlValues($response, '//select[@name="status"]/option[@selected]/@value'));

        $response = $this->get(route('admin.users.index', ['status' => 'active']));
        $this->assertCount(2, $response->viewData('users')->items());
    }

    public function test_index_sorts_by_last_login_with_an_id_tiebreaker(): void
    {
        $admin = $this->actingAsAdmin();
        $admin->updateSilently(['last_login_at' => now()->subDays(3)]);
        $first = User::factory()->create(['last_login_at' => now()->subDay()]);
        $second = User::factory()->create(['last_login_at' => now()->subDay()]);

        $response = $this->get(route('admin.users.index', ['sort' => 'last_login_at', 'direction' => 'desc']))
            ->assertViewHas('currentSort', 'last_login_at');

        $this->assertSame(
            [$first->id, $second->id, $admin->id],
            collect($response->viewData('users')->items())->pluck('id')->all(),
        );
    }

    public function test_bulk_block_skips_self_and_unmanageable_users_and_logs_each_change(): void
    {
        $this->seedRolesAndPermissions();
        $actor = $this->actingAsUserWith(['users.view', 'users.edit']);
        $target = User::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->patch(route('admin.users.bulk-status'), [
            'ids' => [$actor->id, $target->id, $admin->id],
            'active' => false,
        ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Заблокировано: 1. Пропущено: 2 (нет прав или собственная учётная запись)');

        $this->assertFalse($target->fresh()->is_active);
        $this->assertTrue($actor->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);

        $log = ActivityLog::where('action', 'updated')
            ->where('subject_type', User::class)
            ->where('subject_id', $target->id)
            ->sole();
        $this->assertSame([true, false], $log->changes['is_active']);
        $this->assertSame($actor->id, $log->user_id);
    }

    public function test_bulk_unblock_of_all_matching_users_respects_the_filters(): void
    {
        $admin = $this->actingAsAdmin();
        $matched = User::factory()->count(3)->create(['name' => 'Locked out', 'is_active' => false]);
        $otherName = User::factory()->create(['name' => 'Someone else', 'is_active' => false]);

        $this->patch(route('admin.users.bulk-status'), [
            'all' => true,
            'active' => true,
            'search' => 'Locked',
            'status' => 'blocked',
        ])->assertSessionHas('success', 'Разблокировано: 3');

        foreach ($matched as $user) {
            $this->assertTrue($user->fresh()->is_active);
        }
        $this->assertFalse($otherName->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_bulk_delete_counts_the_own_account_as_skipped(): void
    {
        $admin = $this->actingAsAdmin();
        $target = User::factory()->create();

        $this->delete(route('admin.users.bulk-destroy'), ['ids' => [$admin->id, $target->id]])
            ->assertSessionHas('success', 'Перемещено в корзину: 1. Пропущено: 1 (нет прав или собственная учётная запись)');
    }

    public function test_bulk_status_requires_the_edit_permission(): void
    {
        $this->actingAsUserWith(['users.view']);
        $target = User::factory()->create();

        $this->patch(route('admin.users.bulk-status'), ['ids' => [$target->id], 'active' => false])
            ->assertForbidden();

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_trashed_rows_report_whether_the_actor_can_manage_them(): void
    {
        $this->seedRolesAndPermissions();
        $this->actingAsUserWith(['users.view', 'users.delete']);
        $plain = User::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $plain->delete();
        $admin->delete();

        $response = $this->get(route('admin.users.trashed', ['sort' => 'id', 'direction' => 'asc']))
            ->assertOk()
            ->assertViewIs('admin.users.trashed')
            ->assertSee($admin->email)
            ->assertSee('Нет прав')
            ->assertDontSee('settings.edit')
            ->assertDontSee('backups.download');

        $this->assertSame(
            [$plain->id, $admin->id],
            collect($response->viewData('users')->items())->pluck('id')->all(),
        );

        foreach ([[$plain, 1], [$admin, 0]] as [$user, $expected]) {
            foreach (['admin.users.restore', 'admin.users.force-delete'] as $route) {
                $this->assertCount($expected, $this->htmlValues($response, sprintf('//form[@action="%s"]', route($route, $user))), $route);
            }
            $this->assertCount($expected, $this->htmlValues($response, sprintf('//input[@class="row-check"][@value="%d"]', $user->id)));
        }
    }

    public function test_show_lists_recent_activity_by_and_about_the_user(): void
    {
        $this->actingAsAdmin();
        $target = User::factory()->create();
        $unrelated = User::factory()->create();
        $target->givePermissionTo('backups.download');

        app(ActivityRecorder::class)->actingAs($target, fn () => ActivityOccurred::dispatch($unrelated, 'updated'));
        app(ActivityRecorder::class)->actingAs($unrelated, fn () => ActivityOccurred::dispatch(null, 'login'));

        $byUser = route('admin.activity-log.index', ['user_id' => $target->id]);
        $aboutUser = route('admin.activity-log.index', ['subject_type' => User::class, 'subject_id' => $target->id]);

        $response = $this->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertViewIs('admin.users.show')
            ->assertSee($byUser)
            ->assertSee($aboutUser)
            // The user's permissions are not on the page.
            ->assertDontSee('backups.download');

        // The factory "created" entry for the target plus its own action.
        $this->assertSame(['updated', 'created'], array_column($response->viewData('activity'), 'action'));
        $this->assertSame(['byUser' => $byUser, 'aboutUser' => $aboutUser], $response->viewData('activityLinks'));
    }

    public function test_show_hides_activity_without_the_activity_log_permission(): void
    {
        $this->actingAsUserWith(['users.view']);
        $target = User::factory()->create();

        $response = $this->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertDontSee('Последние действия')
            ->assertDontSee(route('admin.activity-log.index'));

        $this->assertSame([], $response->viewData('activity'));
        $this->assertNull($response->viewData('activityLinks'));
    }

    public function test_export_streams_filtered_users_as_safe_csv_and_logs_it(): void
    {
        $admin = $this->actingAsAdmin();
        User::factory()->create(['name' => '=HYPERLINK(1)', 'is_active' => false]);
        User::factory()->create(['name' => 'Active one']);

        $response = $this->get(route('admin.users.export', ['status' => 'blocked']));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $lines = array_values(array_filter(explode("\n", $csv)));

        $this->assertStringStartsWith("\xEF\xBB\xBFID;", $csv);
        $this->assertCount(2, $lines);
        $this->assertStringContainsString(";'=HYPERLINK(1);", $lines[1]);
        $this->assertStringContainsString('Заблокирован', $lines[1]);
        $this->assertStringNotContainsString('Active one', $csv);

        $log = ActivityLog::where('action', 'users_exported')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([null, 1], $log->changes['rows']);
    }

    public function test_export_requires_the_view_permission(): void
    {
        $this->actingAsUserWith([]);

        $this->get(route('admin.users.export'))->assertForbidden();
    }

    public function test_export_writes_only_the_chosen_columns(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['name' => 'Zed', 'email' => 'zed@example.com']);

        $csv = $this->get(route('admin.users.export', ['columns' => 'email,bogus,name', 'search' => 'Zed']))
            ->assertOk()
            ->streamedContent();
        $lines = array_values(array_filter(explode("\n", $csv)));

        // Declared order wins over the request order; unknown keys are ignored.
        $this->assertSame("\xEF\xBB\xBFИмя;Email", $lines[0]);
        $this->assertSame('Zed;zed@example.com', $lines[1]);
    }

    public function test_export_as_xlsx_builds_a_workbook_and_logs_it(): void
    {
        $this->actingAsAdmin();
        User::factory()->create(['name' => '=HYPERLINK(1)', 'email' => 'f@example.com']);

        $response = $this->get(route('admin.users.export', [
            'format' => 'xlsx',
            'columns' => 'id,name',
            'search' => 'HYPERLINK',
        ]))->assertOk();

        $this->assertStringContainsString('spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $path = tempnam(sys_get_temp_dir(), 'xlsx-test');
        file_put_contents($path, $response->streamedContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('xl/workbook.xml'));
        $zip->close();
        unlink($path);

        $xml = simplexml_load_string($sheet);
        $rows = $xml->sheetData->row;
        $this->assertCount(2, $rows);
        $this->assertSame(['ID', 'Имя'], array_map(fn ($c) => (string) $c->is->t, iterator_to_array($rows[0]->c, false)));
        // Numbers stay numeric; text stays text, so a formula-like name is not a formula.
        $this->assertNotEmpty((string) $rows[1]->c[0]->v);
        $this->assertSame('inlineStr', (string) $rows[1]->c[1]['t']);
        $this->assertSame('=HYPERLINK(1)', (string) $rows[1]->c[1]->is->t);
        $this->assertStringNotContainsString('<f>', $sheet);

        $this->assertSame([null, 1], ActivityLog::where('action', 'users_exported')->sole()->changes['rows']);
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $this->actingAsUserWith(['users.view']);
        $exact = User::factory()->create(['email' => 'a_b@example.test']);
        User::factory()->create(['email' => 'axb@example.test']);
        $percent = User::factory()->create(['name' => '100% done']);
        User::factory()->create(['name' => '1000 done']);

        foreach (['a_b@' => $exact, '100%' => $percent] as $search => $expected) {
            $response = $this->get(route('admin.users.index', ['search' => $search]))->assertOk();
            $this->assertSame([$expected->id], collect($response->viewData('users')->items())->pluck('id')->all());
        }
    }

    public function test_deleting_from_a_filtered_list_returns_to_the_same_view(): void
    {
        $this->actingAsAdmin();
        $target = User::factory()->create(['name' => 'Target']);
        $list = route('admin.users.index', ['search' => 'Tar', 'sort' => 'name']);

        $this->from($list)->delete(route('admin.users.destroy', $target))->assertRedirect($list);

        // From the user page (the record is gone) the plain list is used.
        $other = User::factory()->create();
        $this->from(route('admin.users.show', $other))
            ->delete(route('admin.users.destroy', $other))
            ->assertRedirect(route('admin.users.index'));
    }

    public function test_a_page_past_the_end_redirects_to_the_last_page(): void
    {
        $this->actingAsUserWith(['users.view']);

        $this->get(route('admin.users.index', ['page' => 50, 'search' => 'x']))
            ->assertRedirect(route('admin.users.index', ['page' => 1, 'search' => 'x']));
    }

    public function test_trash_routes_reject_non_numeric_ids(): void
    {
        $this->actingAsAdmin();

        $this->patch('/admin/users/restore/abc')->assertNotFound();
        $this->delete('/admin/users/force/abc')->assertNotFound();
    }

    private function createUsersWithRole(Role $role, int $count): void
    {
        User::factory()->count($count)->create()->each(function (User $user) use ($role) {
            $user->assignRole($role);
            $user->givePermissionTo(Permission::findByName('users.view', 'web'));
        });
    }

    private function countQueries(callable $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $callback();

        return $count;
    }
}
