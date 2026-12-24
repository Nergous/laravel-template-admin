<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\Access\RbacGuard;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * On a fresh DB (migrations only, no seeds — as with `composer setup` without seeds
     * or a Docker prod with RUN_SEEDS=false) the command must produce a WORKING admin:
     * with the superadmin role AND the full set of permissions, not an empty role. Otherwise
     * the admin gets a 403 in every section (B1).
     */
    public function test_creates_admin_with_full_permissions_on_fresh_database(): void
    {
        $this->artisan('app:create-admin', ['email' => 'boss@example.test', 'name' => 'Boss'])
            ->expectsQuestion('Введите пароль', 'Str0ng!Passw0rd#42')
            ->expectsQuestion('Повторите пароль', 'Str0ng!Passw0rd#42')
            ->assertSuccessful();

        $user = User::where('email', 'boss@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole(app(RbacGuard::class)->superadminRole()));
        $this->assertTrue($user->can('users.view'));
        $this->assertTrue($user->can('settings.edit'));

        // Real check: the admin opens the section instead of hitting a 403.
        $this->actingAs($user);
        $this->get(route('admin.users.index'))->assertOk();
    }

    public function test_is_idempotent_and_updates_existing_user(): void
    {
        $this->artisan('app:create-admin', ['email' => 'boss@example.test', 'name' => 'Boss'])
            ->expectsQuestion('Введите пароль', 'Str0ng!Passw0rd#42')
            ->expectsQuestion('Повторите пароль', 'Str0ng!Passw0rd#42')
            ->assertSuccessful();

        $this->artisan('app:create-admin', ['email' => 'boss@example.test', 'name' => 'Boss Renamed'])
            ->expectsQuestion('Введите пароль', 'Upd4ted!Passw0rd#42')
            ->expectsQuestion('Повторите пароль', 'Upd4ted!Passw0rd#42')
            ->assertSuccessful();

        $this->assertSame(1, User::where('email', 'boss@example.test')->count());
        $user = User::where('email', 'boss@example.test')->firstOrFail();
        $this->assertSame('Boss Renamed', $user->name);
        $this->assertTrue($user->can('users.view'));
    }

    /** Permissions configured in the admin panel must survive (re)creating an admin on a live database. */
    public function test_keeps_role_permissions_configured_in_the_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Role::findByName('operator')->syncPermissions(['media.view']);
        Role::findByName(app(RbacGuard::class)->superadminRole())->revokePermissionTo('backups.delete');

        $this->artisan('app:create-admin', ['email' => 'boss@example.test', 'name' => 'Boss'])
            ->expectsQuestion('Введите пароль', 'Str0ng!Passw0rd#42')
            ->expectsQuestion('Повторите пароль', 'Str0ng!Passw0rd#42')
            ->assertSuccessful();

        $this->assertSame(['media.view'], Role::findByName('operator')->permissions()->pluck('name')->all());
        // The superadmin is the exception: it must hold every permission, so a missing one is restored.
        $this->assertTrue(User::where('email', 'boss@example.test')->firstOrFail()->can('backups.delete'));
    }
}
