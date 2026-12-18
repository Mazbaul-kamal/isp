<?php

use App\Models\User;
use App\Modules\Core\Models\District;
use Database\Seeders\GeoSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

it('renders every admin page for a Super Admin', function (string $route) {
    $this->actingAs(userWithRole())->get(route($route))->assertOk();
})->with(['dashboard', 'users.index', 'users.create', 'roles.index', 'roles.create', 'settings.edit', 'audit.index', 'about', 'profile.edit', 'profile.security', 'notifications.index']);

it('shows only permitted menu items', function () {
    $support = userWithRole('Support Agent');

    $this->actingAs($support)->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee(route('users.index'))
        ->assertDontSee(route('settings.edit'));
});

it('returns command palette entries the user may open', function () {
    $admin = userWithRole();
    User::factory()->create(['name' => 'Jamal Hossain'])->assignRole('Collector');

    $response = $this->actingAs($admin)->getJson(route('search', ['q' => 'Jamal']))->assertOk();

    expect(collect($response->json('pages'))->pluck('url'))->toContain(route('users.index'))
        ->and($response->json('records.0.label'))->toBe('Jamal Hossain');
});

it('records logins and shows audit details', function () {
    $admin = userWithRole('Super Admin', ['email' => 'audit@example.com']);
    $this->post('/login', ['login' => 'audit@example.com', 'password' => 'password']);

    $activity = Activity::query()->where('event', 'login')->firstOrFail();

    $this->actingAs($admin)->getJson(route('audit.index', ['draw' => 1]))->assertOk()->assertJsonPath('recordsTotal', Activity::count());
    $this->actingAs($admin)->get(route('audit.show', $activity))->assertOk()->assertSee($admin->name);
});

it('opens a notification, marks it read and follows its link', function () {
    $user = userWithRole();
    $notification = DatabaseNotification::create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->id,
        'data' => ['title' => 'Bill due', 'url' => route('users.index')],
    ]);

    $this->actingAs($user)->get(route('dashboard'))->assertSee('Bill due');
    $this->actingAs($user)->get(route('notifications.open', $notification->id))->assertRedirect(route('users.index'));
    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('serves Bangladesh address lookups', function () {
    $this->seed(GeoSeeder::class);
    $user = userWithRole();

    $this->actingAs($user)->getJson(route('geo.divisions'))->assertOk()->assertJsonCount(8);
    $bogura = District::where('name', 'Bogura')->firstOrFail();
    $this->actingAs($user)->getJson(route('geo.upazilas', $bogura))->assertOk()->assertJsonCount(12);
});

it('updates own profile and password through Fortify', function () {
    $user = userWithRole();

    $this->actingAs($user)->put(route('user-profile-information.update'), [
        'name' => 'New Name', 'email' => $user->email, 'phone' => '01912345678', 'locale' => 'en', 'theme' => 'dark',
    ])->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('New Name')->phone->toBe('01912345678')->theme->toBe('dark');

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
    ])->assertSessionHasNoErrors();
});
