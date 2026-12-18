<?php

use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;

function enableDemoNetwork(): void
{
    app(SettingsService::class)->set(['network.demo_mode' => true]);
}

it('shows network pages to admins and hides them from collectors', function () {
    $admin = userWithRole('ISP Owner');
    $collector = userWithRole('Collector');
    $router = Router::factory()->create();
    enableDemoNetwork();

    foreach (['routers.index', 'routers.create', 'zones.index', 'nodes.index', 'packages.index', 'packages.create', 'pools.index'] as $name) {
        $this->actingAs($admin)->get(route($name))->assertOk();
        $this->actingAs($collector)->get(route($name))->assertForbidden();
    }

    $this->actingAs($admin)->get(route('routers.show', $router))->assertOk()->assertSee('CCR2004');
    $this->actingAs($admin)->get(route('zones.create'))->assertOk()->assertSee('data-ajax', false);
});

it('lets a technician view routers but not change them', function () {
    $tech = userWithRole('Technician');
    $router = Router::factory()->create();

    $this->actingAs($tech)->get(route('routers.index'))->assertOk();
    $this->actingAs($tech)->get(route('routers.edit', $router))->assertForbidden();
    $this->actingAs($tech)->delete(route('routers.destroy', $router))->assertForbidden();
    $this->actingAs($tech)->get(route('packages.create'))->assertForbidden();
});

it('adds a router, tests the connection in demo mode and keeps the password on edit', function () {
    $admin = userWithRole('ISP Owner');
    enableDemoNetwork();

    $response = $this->actingAs($admin)->post(route('routers.store'), [
        'name' => 'Sherpur POP',
        'driver' => 'mikrotik',
        'host' => '103.120.10.1',
        'api_port' => 8728,
        'username' => 'mkodex',
        'password' => 'router-secret',
        'is_active' => '1',
    ]);

    $router = Router::query()->sole();
    $response->assertRedirect(route('routers.show', $router))->assertSessionHas('success');
    expect($router->status)->toBe('online')
        ->and($router->board)->toBe('CCR2004-1G-12S+2XS')
        ->and($router->getRawOriginal('password'))->not->toBe('router-secret')
        ->and($router->password)->toBe('router-secret');

    $this->actingAs($admin)->put(route('routers.update', $router), [
        'name' => 'Sherpur POP CCR', 'driver' => 'mikrotik', 'host' => '103.120.10.1', 'api_port' => 8729, 'api_ssl' => '1', 'username' => 'mkodex', 'password' => '',
    ])->assertRedirect(route('routers.show', $router));

    expect($router->fresh()->password)->toBe('router-secret')
        ->and($router->fresh()->api_ssl)->toBeTrue();

    $this->actingAs($admin)->postJson(route('routers.test', $router))->assertOk()->assertJsonPath('message', fn ($m) => str_contains($m, 'CCR') || str_contains($m, $router->name));
});

it('marks a router offline and shows the error when it cannot be reached', function () {
    $admin = userWithRole('ISP Owner');
    app(SettingsService::class)->set(['network.api_timeout' => 2]);
    $router = Router::factory()->create(['host' => '127.0.0.1', 'api_port' => 1]);

    $this->actingAs($admin)->postJson(route('routers.test', $router))->assertStatus(422)->assertJsonStructure(['message']);
    expect($router->fresh()->status)->toBe('offline')->and($router->fresh()->last_error)->not->toBeEmpty();

    $this->actingAs($admin)->get(route('routers.show', $router))->assertOk()->assertSee(__('Could not reach this router.'));
});

it('validates router input', function () {
    $admin = userWithRole('ISP Owner');

    $this->actingAs($admin)->post(route('routers.store'), ['name' => '', 'driver' => 'mikrotik', 'host' => 'bad host;', 'api_port' => 99999])
        ->assertSessionHasErrors(['name', 'host', 'api_port', 'username', 'password']);
});

it('imports IP pools and profiles from the router', function () {
    $admin = userWithRole('ISP Owner');
    enableDemoNetwork();
    $router = Router::factory()->create();

    $this->actingAs($admin)->postJson(route('routers.import-pools', $router))->assertOk();
    expect($router->ipPools()->pluck('name')->sort()->values()->all())->toBe(['pppoe-pool', 'static-pool']);

    $this->actingAs($admin)->postJson(route('routers.import-pools', $router))->assertOk();
    expect($router->ipPools()->count())->toBe(2);

    $this->actingAs($admin)->getJson(route('routers.profiles', $router))->assertOk()->assertJsonFragment(['10Mbps']);
});

it('soft deletes a router with an audit entry', function () {
    $admin = userWithRole('ISP Owner');
    $router = Router::factory()->create(['name' => 'Old POP']);

    $this->actingAs($admin)->delete(route('routers.destroy', $router))->assertRedirect(route('routers.index'));

    $this->assertSoftDeleted($router);
    $this->assertDatabaseHas('activity_log', ['subject_type' => $router->getMorphClass(), 'subject_id' => $router->id, 'event' => 'deleted']);
});

it('manages zones through the AJAX drawer and protects zones in use', function () {
    $admin = userWithRole('ISP Owner');

    $this->actingAs($admin)->postJson(route('zones.store'), ['name' => 'Sherpur', 'name_bn' => 'শেরপুর', 'code' => 'SHR', 'is_active' => '1'])
        ->assertOk()->assertJsonStructure(['message']);
    $parent = Zone::query()->sole();

    $this->actingAs($admin)->postJson(route('zones.store'), ['name' => 'Sherpur Bazar', 'parent_id' => $parent->id])->assertOk();
    $child = Zone::query()->where('name', 'Sherpur Bazar')->sole();

    $this->actingAs($admin)->putJson(route('zones.update', $parent), ['name' => 'Sherpur', 'parent_id' => $child->id])
        ->assertUnprocessable()->assertJsonValidationErrors('parent_id');

    $this->actingAs($admin)->postJson(route('zones.store'), ['name' => 'Dup', 'code' => 'SHR'])->assertJsonValidationErrors('code');

    $this->actingAs($admin)->deleteJson(route('zones.destroy', $parent))->assertUnprocessable();
    $this->actingAs($admin)->deleteJson(route('zones.destroy', $child))->assertOk();
    $this->assertSoftDeleted($child);

    $this->actingAs($admin)->putJson(route('zones.update', $parent), ['name' => 'Sherpur', 'is_active' => '0'])->assertOk();
    expect($parent->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->getJson(route('zones.index', ['draw' => 1, 'search' => ['value' => 'শেরপুর']]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1);
});

it('manages POP, OLT and boxes', function () {
    $admin = userWithRole('ISP Owner');
    $zone = Zone::factory()->create();

    $this->actingAs($admin)->postJson(route('nodes.store'), ['type' => 'pop', 'name' => 'Sherpur POP', 'code' => 'POP-1', 'zone_id' => $zone->id])->assertOk();
    $pop = NetworkNode::query()->sole();

    $this->actingAs($admin)->postJson(route('nodes.store'), ['type' => 'box', 'name' => 'Box 1', 'parent_id' => $pop->id, 'total_ports' => 8, 'latitude' => 24.85, 'longitude' => 89.37])->assertOk();
    $this->actingAs($admin)->postJson(route('nodes.store'), ['type' => 'box', 'name' => 'Far box', 'latitude' => 51.5, 'longitude' => 0.1])
        ->assertJsonValidationErrors(['latitude', 'longitude']);

    $this->actingAs($admin)->deleteJson(route('nodes.destroy', $pop))->assertUnprocessable();

    $this->actingAs($admin)
        ->getJson(route('nodes.index', ['draw' => 1, 'filters' => ['type' => 'box']]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1);
});

it('creates packages with Bangla digits, toggles and deletes them', function () {
    $admin = userWithRole('ISP Owner');

    $this->actingAs($admin)->post(route('packages.store'), [
        'name' => 'Home 20',
        'name_bn' => 'হোম ২০',
        'connection_type' => 'pppoe',
        'download_mbps' => '২০',
        'upload_mbps' => '',
        'price' => '৮০০',
        'validity_days' => 30,
        'router_profile' => '20Mbps',
        'is_active' => '1',
    ])->assertRedirect(route('packages.index'));

    $package = Package::query()->sole();
    expect((float) $package->download_mbps)->toBe(20.0)
        ->and((float) $package->upload_mbps)->toBe(20.0)
        ->and((float) $package->price)->toBe(800.0)
        ->and($package->show_in_portal)->toBeFalse()
        ->and($package->rateLimit())->toBe('20M/20M');

    $this->actingAs($admin)->post(route('packages.store'), ['name' => 'Home 20', 'connection_type' => 'pppoe', 'download_mbps' => 5, 'price' => 1, 'validity_days' => 30])
        ->assertSessionHasErrors(['name', 'router_profile']);

    $this->actingAs($admin)->patch(route('packages.toggle', $package))->assertSessionHas('success');
    expect($package->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete(route('packages.destroy', $package))->assertRedirect(route('packages.index'));
    $this->assertSoftDeleted($package);
});

it('manages IP pools and checks the range', function () {
    $admin = userWithRole('ISP Owner');
    $router = Router::factory()->create();

    $this->actingAs($admin)->postJson(route('pools.store'), ['router_id' => $router->id, 'name' => 'pppoe', 'type' => 'dynamic', 'range_start' => '10.0.0.2', 'range_end' => '10.0.3.254'])->assertOk();
    expect(IpPool::query()->sole()->size())->toBe(1021);

    $this->actingAs($admin)->postJson(route('pools.store'), ['router_id' => $router->id, 'name' => 'pppoe', 'type' => 'dynamic', 'range_start' => '10.0.9.9', 'range_end' => '10.0.0.1'])
        ->assertJsonValidationErrors(['name', 'range_end']);

    $this->actingAs($admin)->postJson(route('pools.store'), ['router_id' => $router->id, 'name' => 'public', 'type' => 'static', 'range_start' => '103.1.1.2', 'range_end' => '103.1.1.6', 'static_ip_charge' => ''])->assertOk();

    $pool = IpPool::query()->where('name', 'pppoe')->sole();
    $this->actingAs($admin)->deleteJson(route('pools.destroy', $pool))->assertOk();
    $this->assertSoftDeleted($pool);
});

it('checks every active router on schedule', function () {
    enableDemoNetwork();
    $active = Router::factory()->create();
    $inactive = Router::factory()->create(['is_active' => false]);

    $this->artisan('network:check-routers')->assertSuccessful();

    expect($active->fresh()->status)->toBe('online')->and($inactive->fresh()->status)->toBe('unknown');
});

it('saves the network settings', function () {
    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)->get(route('settings.edit', 'network'))->assertOk();
    $this->actingAs($admin)->put(route('settings.update', 'network'), ['demo_mode' => '1', 'api_timeout' => 8])->assertSessionHas('success');

    expect(setting('network.demo_mode'))->toBeTrue()->and((int) setting('network.api_timeout'))->toBe(8);
});
