<?php

namespace Database\Seeders;

use App\Modules\Core\Services\ModuleRegistry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates every module permission and the standard roles with sensible defaults.
 * Safe to run again after new modules are added: it only adds what is missing
 * and does not take away permissions an admin granted from the UI.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Default permission patterns per role ("*" = everything, "users.*" = every users permission).
     * Super Admin is handled by a Gate::before rule and needs no permissions.
     */
    public const ROLE_DEFAULTS = [
        'Super Admin' => [],
        'ISP Owner' => ['*'],
        'Manager' => ['*', '!roles.manage', '!settings.update'],
        'Billing Officer' => ['dashboard.view', 'subscribers.view', 'subscribers.status', 'subscribers.package', 'packages.view', 'billing.*', 'payments.*', 'reports.view', 'sms.send'],
        'Collector' => ['subscribers.view', 'payments.collect'],
        'Technician' => ['subscribers.view', 'subscribers.kyc', 'connections.view', 'connections.manage', 'routers.view', 'zones.view', 'tickets.view', 'tickets.create', 'tickets.update', 'inventory.view'],
        'Support Agent' => ['dashboard.view', 'subscribers.view', 'connections.view', 'connections.manage', 'packages.view', 'tickets.*', 'outages.manage', 'sms.send'],
        'Reseller' => ['reseller.panel'],
    ];

    public function run(ModuleRegistry $modules): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = $modules->permissionNames();

        foreach ($all as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLE_DEFAULTS as $roleName => $patterns) {
            $role = Role::findOrCreate($roleName, 'web');
            $wanted = self::resolvePatterns($patterns, $all);
            $role->givePermissionTo(array_diff($wanted, $role->permissions->pluck('name')->all()));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  list<string>  $patterns
     * @param  list<string>  $all
     * @return list<string>
     */
    public static function resolvePatterns(array $patterns, array $all): array
    {
        $include = array_filter($patterns, fn (string $p): bool => ! str_starts_with($p, '!'));
        $exclude = array_map(fn (string $p): string => substr($p, 1), array_diff($patterns, $include));

        return array_values(array_filter($all, fn (string $name): bool => Str::is($include, $name) && ! Str::is($exclude, $name)));
    }
}
