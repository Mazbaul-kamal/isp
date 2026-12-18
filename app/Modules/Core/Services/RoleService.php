<?php

namespace App\Modules\Core\Services;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    /** Roles that ship with the product: they can be edited but not renamed or deleted. */
    public const SYSTEM_ROLES = ['Super Admin', 'ISP Owner', 'Manager', 'Billing Officer', 'Collector', 'Technician', 'Support Agent', 'Reseller'];

    /**
     * @param  list<string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($name, $permissions): Role {
            /** @var Role $role */
            $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);

            activity('roles')->performedOn($role)->event('created')
                ->withProperties(['permissions' => $permissions])->log('Role created');

            return $role;
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($role, $name, $permissions): Role {
            $before = $role->permissions->pluck('name')->sort()->values()->all();

            if (! self::isSystem($role)) {
                $role->update(['name' => $name]);
            }

            $role->syncPermissions($permissions);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $after = collect($permissions)->sort()->values()->all();

            activity('roles')->performedOn($role)->event('updated')->withProperties([
                'added' => array_values(array_diff($after, $before)),
                'removed' => array_values(array_diff($before, $after)),
            ])->log('Role updated');

            return $role;
        });
    }

    public function delete(Role $role): void
    {
        activity('roles')->event('deleted')->withProperties(['name' => $role->name])->log('Role deleted');
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function isSystem(Role $role): bool
    {
        return in_array($role->name, self::SYSTEM_ROLES, true);
    }
}
