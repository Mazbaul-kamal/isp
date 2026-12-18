<?php

use App\Models\User;
use App\Modules\Core\Services\SettingsService;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(fn () => seedRoles());

it('shows the login page with Mkodex credit', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Mkodex')
        ->assertSee(__('Designed & Developed by'));
});

it('redirects guests from the dashboard to login', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('signs in with email', function () {
    $user = userWithRole('Manager', ['email' => 'manager@example.com']);

    $this->post('/login', ['login' => 'manager@example.com', 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
});

it('signs in with a Bangladeshi mobile number in any common format', function (string $typed) {
    $user = userWithRole('Manager', ['phone' => '01712345678']);

    $this->post('/login', ['login' => $typed, 'password' => 'password'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
})->with(['01712345678', '+8801712345678', '০১৭১২৩৪৫৬৭৮']);

it('rejects a wrong password', function () {
    userWithRole('Manager', ['email' => 'm@example.com']);

    $this->from('/login')->post('/login', ['login' => 'm@example.com', 'password' => 'wrong'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('blocks inactive users from signing in', function () {
    userWithRole('Manager', ['email' => 'off@example.com', 'status' => User::STATUS_INACTIVE]);

    $this->post('/login', ['login' => 'off@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('signs out a user who is deactivated mid-session', function () {
    $user = userWithRole('Manager');
    $this->actingAs($user);
    $user->update(['status' => User::STATUS_INACTIVE]);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('rate limits login attempts', function () {
    userWithRole('Manager', ['email' => 'rl@example.com']);
    RateLimiter::clear('rl@example.com|127.0.0.1');

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['login' => 'rl@example.com', 'password' => 'wrong']);
    }

    $this->post('/login', ['login' => 'rl@example.com', 'password' => 'wrong'])->assertStatus(429);
});

it('has no public registration', function () {
    $this->get('/register')->assertNotFound();
});

it('asks for a 2FA code when two-factor is on', function () {
    $user = userWithRole('Manager', ['email' => 'tfa@example.com']);
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-one'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->post('/login', ['login' => 'tfa@example.com', 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'code-one'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('forces admin roles to set up 2FA when required in settings', function () {
    app(SettingsService::class)->set([
        'security.require_2fa_for_admins' => true,
        'security.admin_roles' => ['Manager'],
    ]);

    $manager = userWithRole('Manager');
    $this->actingAs($manager)->get('/dashboard')->assertRedirect(route('profile.security'));
    $this->actingAs($manager)->get(route('profile.security'))->assertOk();

    $support = userWithRole('Support Agent');
    $this->actingAs($support)->get('/dashboard')->assertOk();
});
