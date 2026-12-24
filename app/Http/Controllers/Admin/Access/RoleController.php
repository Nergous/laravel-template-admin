<?php

namespace App\Http\Controllers\Admin\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\RoleFilterRequest;
use App\Http\Requests\Access\RoleRequest;
use App\Models\Role;
use App\Services\Access\PermissionCatalog;
use App\Services\Access\RoleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Role management: list, CRUD and the role's permission set.
 *
 * The controller handles HTTP: it validates input (RoleRequest), passes data
 * to the views (including grouped permissions and authorship) and redirects. Access is defined by the routes (roles.* permissions, RolePolicy
 * via "can:update,role" / "can:delete,role"). Orchestration and invariants
 * (transactions, syncPermissions, change logging, system role protection) live
 * in App\Services\Access\RoleService.
 *
 * System roles (is_system) are protected: they cannot be renamed or deleted.
 * Role actions are written to the activity log (ActivityLog). Resource pages
 * give stable URLs for viewing, creating and editing roles.
 */
class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roles,
        private readonly PermissionCatalog $permissions,
    ) {}

    /**
     * Role list with permission and user counts, search, sorting and page size.
     */
    public function index(RoleFilterRequest $request): View|RedirectResponse
    {
        // Permissions are loaded for RolePolicy (edit and delete buttons).
        $roles = $this->roles->listQuery($request->search())
            ->with('permissions:id,name')
            ->withCount(['permissions', 'users'])
            ->orderBy($request->sortColumn(), $request->sortDirection())
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        if ($redirect = $this->redirectPastLastPage($roles, $request)) {
            return $redirect;
        }

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionsTotal' => $this->permissions->count(),
            ...$request->sortProps(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', [
            'role' => null,
            'groups' => $this->permissions->matrixGroups(),
        ]);
    }

    /** Creates a role, assigns permissions and logs the action. */
    public function store(RoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->fields(), $request->permissionsToSync() ?? [], $request->user());

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('success', 'Роль создана');
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $this->loadDetails($role),
            'groups' => $this->permissions->matrixGroups(),
        ]);
    }

    /**
     * Updates the role and its permissions (a system role cannot be renamed —
     * a service rule) and logs the action. Permissions are synced only when
     * permissions[] is passed (RoleRequest::permissionsToSync()).
     */
    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->fields(), $request->permissionsToSync(), $request->user());

        return redirect()
            ->route('admin.roles.show', $role)
            ->with('success', 'Роль обновлена');
    }

    /** Deletes a role (system roles and roles assigned to users cannot be deleted — service rules) and logs the action. */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->roles->delete($role, $request->user());

        return $this->redirectToList('admin.roles.index')
            ->with('success', 'Роль удалена');
    }

    public function show(Role $role): View
    {
        return view('admin.roles.show', [
            'role' => $this->loadDetails($role),
            'groups' => $this->permissions->matrixGroups(),
        ]);
    }

    private function loadDetails(Role $role): Role
    {
        return $role->load(['permissions:id,name', 'creator:id,name', 'editor:id,name'])->loadCount('users');
    }
}
