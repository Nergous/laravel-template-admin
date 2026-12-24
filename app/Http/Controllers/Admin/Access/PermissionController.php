<?php

namespace App\Http\Controllers\Admin\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\BulkTogglePermissionsRequest;
use App\Http\Requests\Access\TogglePermissionRequest;
use App\Models\Role;
use App\Services\Access\PermissionCatalog;
use App\Services\Access\PermissionService;
use App\Services\Access\RbacGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Permission management: the "role × permission" matrix. Permissions themselves
 * are defined in code (seeders and migrations): a permission that is never
 * checked has no effect, and renaming one that code checks would break access.
 *
 * The controller handles HTTP: it validates input, passes the matrix to the view
 * and answers the toggle requests. Orchestration and invariants (privilege-escalation protection,
 * superadmin role protection, logging) live in App\Services\Access\PermissionService.
 *
 * The superadmin role's permissions (config('rbac.superadmin_role')) cannot be changed.
 */
class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly RbacGuard $rbac,
    ) {}

    /**
     * The "role × permission" matrix: roles are columns, permission groups are
     * rows. The superadmin column is locked.
     */
    public function index(PermissionCatalog $catalog): View
    {
        $roles = Role::with('permissions:id,name')->orderBy('name')->get();

        return view('admin.permissions.index', [
            'roles' => $roles,
            'lockedIds' => $roles->filter(fn (Role $role) => $this->rbac->isSuperadminRole($role))->modelKeys(),
            'superadminRole' => $this->rbac->superadminRole(),
            'groups' => $catalog->matrixGroups(),
        ]);
    }

    /**
     * Toggles one matrix cell: grant or revoke a permission for a role.
     * Privilege-escalation protection and logging live in the service.
     */
    public function toggle(TogglePermissionRequest $request): JsonResponse|RedirectResponse
    {
        $this->permissions->toggle(
            $request->role(),
            $request->validated('permission'),
            $request->boolean('granted'),
            $request->user(),
        );

        return $this->saved($request, 'Матрица доступа обновлена');
    }

    /**
     * Bulk toggle: a whole row (one permission for several roles) or a group
     * column (several permissions for one role). The rules live in the service.
     */
    public function toggleMany(BulkTogglePermissionsRequest $request): JsonResponse|RedirectResponse
    {
        $changed = $this->permissions->toggleMany(
            $request->validated('role_ids'),
            $request->validated('permissions'),
            $request->boolean('granted'),
            $request->user(),
        );

        return $this->saved($request, "Матрица доступа обновлена. Изменено ролей: {$changed}");
    }

    /** The matrix page saves cells with fetch; a plain form submit goes back. */
    private function saved(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('success', $message);
    }
}
