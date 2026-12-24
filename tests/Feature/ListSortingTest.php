<?php

namespace Tests\Feature;

use App\Http\Requests\Access\RoleFilterRequest;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ListSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_index_exposes_validated_default_sort(): void
    {
        $this->actingAsAdmin();

        $this->assertSorted($this->get('/admin/users'), 'admin.users.index', 'id', 'desc');
    }

    public function test_users_index_rejects_invalid_sort_and_keeps_display_in_sync(): void
    {
        $this->actingAsAdmin();

        $this->assertSorted($this->get('/admin/users?sort=bogus&direction=garbage'), 'admin.users.index', 'id', 'desc');
    }

    public function test_users_index_honors_valid_sort_query(): void
    {
        $this->actingAsAdmin();

        $response = $this->get('/admin/users?sort=name&direction=asc');

        $this->assertSorted($response, 'admin.users.index', 'name', 'asc');
        // The header of the sorted column shows the direction.
        $this->assertCount(1, $this->htmlValues($response, '//a[@class="sort-link"][contains(@aria-label, "по возрастанию")]'));
    }

    public function test_users_trashed_exposes_validated_sort(): void
    {
        $this->actingAsAdmin();

        $this->assertSorted($this->get('/admin/users/trashed?direction=garbage'), 'admin.users.trashed', 'id', 'desc');
    }

    public function test_media_index_exposes_validated_default_sort(): void
    {
        $this->actingAsAdmin();

        $this->assertSorted($this->get('/admin/media'), 'admin.media.index', 'created_at', 'desc');
    }

    public function test_media_index_sorts_by_size_for_the_file_list(): void
    {
        $this->actingAsAdmin();
        Media::create(['filename' => 'media/small.txt', 'original_name' => 'small.txt', 'size' => 10]);
        Media::create(['filename' => 'media/big.txt', 'original_name' => 'big.txt', 'size' => 5000]);

        $response = $this->get('/admin/media?sort=size&direction=desc')
            ->assertViewHas('currentSort', 'size')
            ->assertSeeInOrder(['big.txt', 'small.txt']);

        $this->assertSame(
            ['big.txt', 'small.txt'],
            collect($response->viewData('media')->items())->pluck('original_name')->all(),
        );
    }

    public function test_media_index_rejects_invalid_sort_column(): void
    {
        $this->actingAsAdmin();

        $this->assertSorted($this->get('/admin/media?sort=bogus'), 'admin.media.index', 'created_at', 'desc');
    }

    public function test_users_index_honors_allowed_page_size(): void
    {
        $this->actingAsAdmin();
        User::factory()->count(30)->create();

        $response = $this->get('/admin/users?per_page=25')->assertViewIs('admin.users.index');

        $this->assertSame(25, $response->viewData('users')->perPage());
        $this->assertCount(25, $response->viewData('users')->items());
        $this->assertSame(['25'], $this->htmlValues($response, '//select[@name="per_page"]/option[@selected]/@value'));
    }

    public function test_users_lists_reject_unlisted_page_size(): void
    {
        $this->actingAsAdmin();

        $this->assertSame(10, $this->get('/admin/users?per_page=5000')->viewData('users')->perPage());
        $this->assertSame(10, $this->get('/admin/users/trashed?per_page=abc')->viewData('users')->perPage());
    }

    public function test_reference_lists_share_sort_and_page_size_with_users(): void
    {
        $this->actingAsAdmin();

        // Enough records for the page size switch to be shown.
        foreach (range(1, 10) as $i) {
            Role::create(['name' => "extra-{$i}", 'guard_name' => 'web']);
        }

        foreach (['roles' => 'admin.roles.index'] as $list => $view) {
            $response = $this->get("/admin/{$list}?sort=created_at&direction=desc&per_page=25");
            $this->assertSorted($response, $view, 'created_at', 'desc');
            $this->assertSame(25, $response->viewData($list)->perPage());
            $this->assertSame(
                array_map(strval(...), RoleFilterRequest::PER_PAGE_OPTIONS),
                $this->htmlValues($response, '//select[@name="per_page"]/option/@value'),
            );

            $response = $this->get("/admin/{$list}?sort=bogus&per_page=5000");
            $this->assertSorted($response, $view, 'name', 'asc');
            $this->assertSame(10, $response->viewData($list)->perPage());
        }
    }

    public function test_roles_index_sorts_by_user_count(): void
    {
        $this->actingAsAdmin();
        $busy = Role::create(['name' => 'busy', 'guard_name' => 'web']);
        Role::create(['name' => 'idle', 'guard_name' => 'web']);
        User::factory()->count(3)->create()->each->assignRole($busy);

        $first = $this->get('/admin/roles?sort=users_count&direction=desc')->assertOk()->viewData('roles')->items()[0];

        $this->assertSame('busy', $first->name);
        $this->assertSame(3, (int) $first->users_count);
    }

    private function assertSorted(TestResponse $response, string $view, string $sort, string $direction): void
    {
        $response->assertOk()
            ->assertViewIs($view)
            ->assertViewHas('currentSort', $sort)
            ->assertViewHas('currentDirection', $direction);
    }
}
