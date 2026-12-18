<?php

use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/**
 * Seed permissions/roles and return a user with the given role.
 */
function userWithRole(string $role = 'Super Admin', array $attributes = []): User
{
    seedRoles();

    return User::factory()->create($attributes)->assignRole($role);
}

function seedRoles(): void
{
    if (Role::query()->doesntExist()) {
        (new RolePermissionSeeder)->run(app(ModuleRegistry::class));
    }
}
