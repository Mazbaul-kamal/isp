<?php

use App\Models\User;

it('lists users as DataTables JSON with search and role filter', function () {
    $admin = userWithRole('Super Admin');
    User::factory()->create(['name' => 'Rahim Uddin'])->assignRole('Collector');
    User::factory()->create(['name' => 'Karim Mia'])->assignRole('Technician');

    $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee(__('Staff Users'));

    $this->actingAs($admin)
        ->getJson(route('users.index', ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => 'Rahim']]))
        ->assertOk()
        ->assertJsonPath('recordsTotal', 3)
        ->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.phone', fn ($v) => is_string($v));

    $this->actingAs($admin)
        ->getJson(route('users.index', ['draw' => 2, 'filters' => ['role' => 'Technician']]))
        ->assertJsonPath('recordsFiltered', 1);
});

it('creates a user with a role and normalizes the phone', function () {
    $admin = userWithRole('ISP Owner');

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Collector One',
        'email' => 'COLLECTOR@example.com',
        'phone' => '+880 1812-345678',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'status' => 'active',
        'roles' => ['Collector'],
    ])->assertRedirect(route('users.index'))->assertSessionHas('success');

    $user = User::query()->where('email', 'collector@example.com')->firstOrFail();
    expect($user->phone)->toBe('01812345678')
        ->and($user->hasRole('Collector'))->toBeTrue();
});

it('validates Bangladeshi mobile numbers', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'X', 'email' => 'x@example.com', 'phone' => '0123', 'password' => 'secret123',
        'password_confirmation' => 'secret123', 'status' => 'active', 'roles' => ['Collector'],
    ])->assertSessionHasErrors('phone');
});

it('does not let non super admins assign the Super Admin role', function () {
    $owner = userWithRole('ISP Owner');

    $this->actingAs($owner)->post(route('users.store'), [
        'name' => 'Sneaky', 'email' => 's@example.com', 'password' => 'secret123',
        'password_confirmation' => 'secret123', 'status' => 'active', 'roles' => ['Super Admin'],
    ])->assertSessionHasErrors('roles.0');
});

it('forbids users without permission', function () {
    $collector = userWithRole('Collector');

    $this->actingAs($collector)->get(route('users.index'))->assertForbidden();
    $this->actingAs($collector)->get(route('roles.index'))->assertForbidden();
    $this->actingAs($collector)->get(route('settings.edit'))->assertForbidden();
});

it('updates a user and keeps the password when blank', function () {
    $admin = userWithRole();
    $user = User::factory()->create()->assignRole('Collector');
    $hash = $user->password;

    $this->actingAs($admin)->put(route('users.update', $user), [
        'name' => 'Renamed', 'email' => $user->email, 'status' => 'active', 'roles' => ['Technician'], 'password' => '',
    ])->assertRedirect(route('users.index'));

    $user->refresh();
    expect($user->name)->toBe('Renamed')
        ->and($user->password)->toBe($hash)
        ->and($user->getRoleNames()->all())->toBe(['Technician']);
});

it('deactivates, deletes and restores a user with audit entries', function () {
    $admin = userWithRole();
    $user = User::factory()->create()->assignRole('Collector');

    $this->actingAs($admin)->patch(route('users.status', $user))->assertSessionHas('success');
    expect($user->fresh()->status)->toBe('inactive');

    $this->actingAs($admin)->delete(route('users.destroy', $user))->assertRedirect(route('users.index'));
    $this->assertSoftDeleted($user);

    $this->actingAs($admin)->patch(route('users.restore', $user->id))->assertSessionHas('success');
    expect($user->fresh()->trashed())->toBeFalse();

    $this->assertDatabaseHas('activity_log', ['subject_id' => $user->id, 'event' => 'deleted', 'log_name' => 'users']);
});

it('prevents deleting or deactivating yourself', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->delete(route('users.destroy', $admin))->assertForbidden();
    $this->actingAs($admin)->patch(route('users.status', $admin))->assertForbidden();
});

it('protects Super Admin accounts from other roles', function () {
    $owner = userWithRole('ISP Owner');
    $super = User::factory()->create()->assignRole('Super Admin');

    $this->actingAs($owner)->get(route('users.edit', $super))->assertForbidden();
    $this->actingAs($owner)->delete(route('users.destroy', $super))->assertForbidden();
});

it('bulk deactivates selected users but never the actor', function () {
    $admin = userWithRole();
    $a = User::factory()->create()->assignRole('Collector');
    $b = User::factory()->create()->assignRole('Collector');

    $this->actingAs($admin)->post(route('users.bulk'), ['action' => 'deactivate', 'ids' => [$a->id, $b->id, $admin->id]])
        ->assertSessionHas('success');

    expect($a->fresh()->status)->toBe('inactive')
        ->and($b->fresh()->status)->toBe('inactive')
        ->and($admin->fresh()->status)->toBe('active');
});

it('resets a user 2FA', function () {
    $admin = userWithRole();
    $user = User::factory()->create(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->assignRole('Manager');

    $this->actingAs($admin)->patch(route('users.reset-2fa', $user))->assertSessionHas('success');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('exports the user list to csv, xlsx and pdf', function (string $format, string $type) {
    $admin = userWithRole();
    User::factory()->count(3)->create()->each->assignRole('Collector');

    $response = $this->actingAs($admin)->get(route('users.index', ['export' => $format]));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain($type);
})->with([
    ['csv', 'text/csv'],
    ['xlsx', 'spreadsheetml'],
    ['pdf', 'application/pdf'],
]);
