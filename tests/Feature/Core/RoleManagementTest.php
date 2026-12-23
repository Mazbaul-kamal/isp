<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

it('creates a custom role with permissions', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->post(route('roles.store'), [
        'name' => 'Area Manager',
        'permissions' => ['dashboard.view', 'users.view'],
    ])->assertRedirect(route('roles.index'));

    $role = Role::findByName('Area Manager');
    expect($role->permissions->pluck('name')->sort()->values()->all())->toBe(['dashboard.view', 'users.view']);
    $this->assertDatabaseHas('activity_log', ['log_name' => 'roles', 'event' => 'created']);
});

it('rejects unknown permissions', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->post(route('roles.store'), ['name' => 'Bad', 'permissions' => ['hack.everything']])
        ->assertSessionHasErrors('permissions.0');
});

it('updates permissions of a built-in role but keeps its name', function () {
    $admin = userWithRole();
    $role = Role::findByName('Support Agent');

    $this->actingAs($admin)->put(route('roles.update', $role), ['name' => 'Renamed', 'permissions' => ['dashboard.view']])
        ->assertRedirect(route('roles.index'));

    $role->refresh();
    expect($role->name)->toBe('Support Agent')
        ->and($role->permissions->pluck('name')->all())->toBe(['dashboard.view']);
});

it('cannot edit Super Admin or delete built-in roles', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->get(route('roles.edit', Role::findByName('Super Admin')))->assertForbidden();
    $this->actingAs($admin)->delete(route('roles.destroy', Role::findByName('Manager')))->assertForbidden();
});

it('deletes an unused custom role but not one in use', function () {
    $admin = userWithRole();
    $role = Role::create(['name' => 'Temp', 'guard_name' => 'web']);

    $used = Role::create(['name' => 'In Use', 'guard_name' => 'web']);
    User::factory()->create()->assignRole('In Use');

    $this->actingAs($admin)->delete(route('roles.destroy', $used))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('roles.destroy', $role))->assertSessionHas('success');

    expect(Role::where('name', 'Temp')->exists())->toBeFalse()
        ->and(Role::where('name', 'In Use')->exists())->toBeTrue();
});

it('lists roles as DataTables JSON', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->getJson(route('roles.index', ['draw' => 1]))
        ->assertOk()
        ->assertJsonPath('recordsTotal', 8);
});

it('lets a Manager view roles but not change them', function () {
    $manager = userWithRole('Manager');

    $this->actingAs($manager)->get(route('roles.index'))->assertOk();
    $this->actingAs($manager)->get(route('roles.create'))->assertForbidden();
});

it('shows each role as a card with edit links only for people who may edit', function () {
    seedRoles();
    $role = Role::findByName('Collector');

    $this->actingAs(userWithRole())->get(route('roles.index'))->assertOk()
        ->assertSee(__('Collector'))
        ->assertSee(route('roles.edit', $role), false)
        ->assertDontSee(route('roles.edit', Role::findByName('Super Admin')).'"', false);

    $this->actingAs(userWithRole('Manager'))->get(route('roles.index'))->assertOk()
        ->assertSee(__('Collector'))
        ->assertDontSee(route('roles.edit', $role), false);
});

it('ticks the permissions a role already has', function () {
    $admin = userWithRole();

    $html = $this->actingAs($admin)->get(route('roles.edit', Role::findByName('Collector')))->assertOk()->getContent();

    expect(preg_match('/value="payments\.collect"\s+checked/', $html))->toBe(1)
        ->and(preg_match('/value="users\.delete"\s+checked/', $html))->toBe(0);
});
