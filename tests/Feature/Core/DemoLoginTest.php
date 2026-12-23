<?php

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DemoAccess;
use Illuminate\Support\Facades\Hash;

function enableDemoLogin(): void
{
    config(['app.demo_login' => true, 'app.demo_staff_password' => 'password']);
}

it('hides demo logins unless the site is a presentation site', function () {
    userWithRole('ISP Owner', ['email' => DemoAccess::email('ISP Owner')]);
    Subscriber::factory()->create(['code' => 'SKY00001', 'status' => Subscriber::STATUS_ACTIVE, 'reseller_id' => null]);

    $this->get('/login')->assertOk()->assertDontSee('demo-card', false);
    $this->post(route('portal.demo'))->assertNotFound();
    $this->assertGuest('subscriber');
});

it('stays off when no demo password is set', function () {
    config(['app.demo_login' => true, 'app.demo_staff_password' => null]);

    expect(DemoAccess::enabled())->toBeFalse();
});

it('offers only existing staff accounts and never the super admin', function () {
    enableDemoLogin();
    userWithRole('ISP Owner', ['email' => DemoAccess::email('ISP Owner')]);
    userWithRole('Super Admin', ['email' => DemoAccess::email('Super Admin')]);

    $this->get('/login')->assertOk()
        ->assertSee('isp-owner@skylink.example')
        ->assertDontSee('super-admin@skylink.example')
        ->assertDontSee('collector@skylink.example');
});

it('signs in with the details on a demo card', function () {
    enableDemoLogin();
    $owner = userWithRole('ISP Owner', ['email' => DemoAccess::email('ISP Owner')]);

    $this->post('/login', ['login' => $owner->email, 'password' => DemoAccess::password()])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($owner);
});

it('opens the sample customer and no other customer', function () {
    enableDemoLogin();
    Subscriber::factory()->create(['code' => 'REAL0001', 'status' => Subscriber::STATUS_ACTIVE, 'reseller_id' => null]);
    $this->post(route('portal.demo'))->assertNotFound();

    $sample = Subscriber::factory()->create(['code' => 'SKY00001', 'status' => Subscriber::STATUS_ACTIVE, 'reseller_id' => null]);
    $this->post(route('portal.demo'))->assertRedirect(route('portal.home'));
    $this->assertAuthenticatedAs($sample, 'subscriber');
});

it('stops demo staff changing settings, roles and staff accounts', function () {
    enableDemoLogin();
    $demo = userWithRole('ISP Owner', ['email' => DemoAccess::email('ISP Owner')]);
    $owner = userWithRole('ISP Owner', ['email' => 'owner@example.com']);

    foreach (['settings.update', 'roles.manage', 'users.create', 'users.update', 'users.delete'] as $ability) {
        expect($demo->can($ability))->toBeFalse()->and($owner->can($ability))->toBeTrue();
    }
    expect($demo->can('subscribers.create'))->toBeTrue();
});

it('keeps demo credentials unchanged', function () {
    enableDemoLogin();
    $demo = userWithRole('Manager', ['email' => DemoAccess::email('Manager')]);

    $this->actingAs($demo)->put('/user/password', [
        'current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
    ]);
    $this->actingAs($demo)->withSession(['auth.password_confirmed_at' => time()])->post('/user/two-factor-authentication');

    $fresh = User::query()->findOrFail($demo->id);
    expect(Hash::check('password', $fresh->password))->toBeTrue()->and($fresh->two_factor_secret)->toBeNull();
});

it('shows two demo cards and folds the rest', function () {
    enableDemoLogin();
    foreach (['ISP Owner', 'Manager', 'Collector', 'Technician'] as $role) {
        userWithRole($role, ['email' => DemoAccess::email($role)]);
    }

    $this->get('/login')->assertOk()->assertSeeInOrder([
        'isp-owner@skylink.example', 'manager@skylink.example', '<details', 'collector@skylink.example', 'technician@skylink.example', '</details>',
    ], false);
});
