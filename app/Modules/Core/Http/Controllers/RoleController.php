<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\DataTables\RoleDataTable;
use App\Modules\Core\Http\Requests\RoleRequest;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Core\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles, private ModuleRegistry $modules) {}

    public function index(Request $request, RoleDataTable $table): Response|View
    {
        Gate::authorize('roles.view');

        return $table->respond($request) ?? view('core.roles.index', [
            'roles' => $table->query($request)->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('roles.manage');

        return view('core.roles.form', ['role' => new Role, 'granted' => [], 'groups' => $this->permissionGroups()]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->validated('name'), $request->validated('permissions', []));

        return redirect()->route('roles.index')->with('success', __('Role :name created.', ['name' => $role->name]));
    }

    public function edit(Role $role): View
    {
        Gate::authorize('roles.manage');
        abort_if($role->name === 'Super Admin', 403, __('Super Admin always has full access.'));

        return view('core.roles.form', [
            'role' => $role,
            'granted' => $role->permissions->pluck('name')->all(),
            'groups' => $this->permissionGroups(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'Super Admin', 403, __('Super Admin always has full access.'));

        $this->roles->update($role, $request->validated('name'), $request->validated('permissions', []));

        return redirect()->route('roles.index')->with('success', __('Role :name updated.', ['name' => $role->name]));
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('roles.manage');
        abort_if(RoleService::isSystem($role), 403, __('Built-in roles cannot be deleted.'));

        if ($role->users()->exists()) {
            return back()->with('error', __('This role is assigned to users. Move them to another role first.'));
        }

        $this->roles->delete($role);

        return redirect()->route('roles.index')->with('success', __('Role deleted.'));
    }

    /**
     * @return array<string, array{name: string, permissions: array<string, string>}>
     */
    private function permissionGroups(): array
    {
        $all = $this->modules->all();

        return collect($this->modules->permissionsByModule())
            ->map(fn (array $permissions, string $key): array => ['name' => $all[$key]['name'], 'permissions' => $permissions])
            ->all();
    }
}
