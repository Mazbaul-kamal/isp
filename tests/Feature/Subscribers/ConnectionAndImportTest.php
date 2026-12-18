<?php

use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true]);
});

it('runs a new connection from request to active subscriber', function () {
    $support = userWithRole('Support Agent');
    $owner = userWithRole('ISP Owner');
    $technician = userWithRole('Technician');
    $zone = Zone::factory()->create();
    $package = Package::factory()->create(['router_profile' => '10Mbps']);
    $router = Router::factory()->create();

    $this->actingAs($support)->post(route('connections.store'), [
        'name' => 'Selina Begum', 'phone' => '01812345678', 'address' => 'Ward 3', 'zone_id' => $zone->id, 'package_id' => $package->id, 'source' => 'phone', 'connection_charge' => '১০০০',
    ])->assertRedirect();
    $request = ConnectionRequest::query()->sole();
    expect($request->number)->toBe('NC'.str_pad((string) $request->id, 5, '0', STR_PAD_LEFT))->and((float) $request->connection_charge)->toBe(1000.0);

    $this->actingAs($support)->post(route('connections.step', [$request, 'install']))->assertSessionHas('error');

    $this->actingAs($technician)->post(route('connections.step', [$request, 'survey']), ['feasible' => '1', 'survey_note' => 'Box 4 has free port'])->assertSessionHas('success');
    $this->actingAs($support)->post(route('connections.step', [$request, 'assign']), ['technician_id' => $technician->id, 'scheduled_at' => now()->addDay()->format('Y-m-d H:i')])->assertSessionHas('success');
    $this->actingAs($technician)->post(route('connections.step', [$request, 'install']), ['installation_note' => 'ONU ZTE F660'])->assertSessionHas('success');
    $this->actingAs($support)->post(route('connections.step', [$request, 'charge']), ['connection_charge' => 1000, 'charge_paid' => 1500])->assertSessionHasErrors('charge_paid');
    $this->actingAs($support)->post(route('connections.step', [$request, 'charge']), ['connection_charge' => 1000, 'charge_paid' => 600])->assertSessionHas('success');

    expect($request->fresh()->stage)->toBe('charge')->and($request->fresh()->chargeDue())->toBe(400.0);

    $this->actingAs($owner)->get(route('subscribers.create', ['connection_request' => $request->id]))->assertOk()->assertSee('Selina Begum');
    $this->actingAs($owner)->post(route('subscribers.store'), [
        'connection_request_id' => $request->id,
        'name' => 'Selina Begum', 'phone' => '01812345678', 'address' => 'Ward 3', 'zone_id' => $zone->id,
        'package_id' => $package->id, 'router_id' => $router->id, 'pppoe_username' => 'selina', 'activate' => '1',
    ])->assertRedirect();

    $subscriber = Subscriber::query()->sole();
    expect($request->fresh()->stage)->toBe('done')
        ->and($request->fresh()->subscriber_id)->toBe($subscriber->id)
        ->and($subscriber->status)->toBe('active')
        ->and((new FakeDriver('router-'.$router->id))->account('selina'))->not->toBeNull();

    $this->actingAs($owner)->get(route('connections.show', $request))->assertOk()->assertSee($subscriber->code);
});

it('closes a request that is not feasible', function () {
    $request = ConnectionRequest::factory()->create();

    $this->actingAs(userWithRole('Technician'))->post(route('connections.step', [$request, 'survey']), ['feasible' => '0'])->assertSessionHasErrors('survey_note');
    $this->actingAs(userWithRole('Technician'))->post(route('connections.step', [$request, 'survey']), ['feasible' => '0', 'survey_note' => 'No line nearby'])->assertSessionHas('success');

    expect($request->fresh()->stage)->toBe(ConnectionRequest::CANCELLED)->and($request->fresh()->isOpen())->toBeFalse();
    $this->actingAs(userWithRole('ISP Owner'))->getJson(route('connections.index', ['draw' => 1, 'filters' => ['stage' => 'open']]))->assertJsonPath('recordsFiltered', 0);
});

it('imports subscribers from a spreadsheet and reports bad rows', function () {
    $owner = userWithRole('ISP Owner');
    $zone = Zone::factory()->create(['code' => 'SHR']);
    Package::factory()->create(['name' => 'Home 20 Mbps', 'router_profile' => '20Mbps']);
    $router = Router::factory()->create(['name' => 'Sherpur POP']);

    $csv = implode("\n", [
        'name,name_bn,phone,alt_phone,nid,address,zone,package,router,pppoe_username,pppoe_password,static_ip,onu_mac,connection_date,expires_at,billing_day,status',
        'Abdur Rahim,আব্দুর রহিম,০১৭১১০০০০০১,,1234567890,Sherpur Bazar,shr,home 20 mbps,Sherpur POP,rahim,123456,,,2026-01-15,2027-01-14,15,active',
        'Karim Mia,,01711000002,,,Ward 2,Unknown zone,Home 20 Mbps,Sherpur POP,karim,123456,,,,,,active',
        'Duplicate,,01711000003,,,Ward 2,SHR,Home 20 Mbps,Sherpur POP,rahim,123456,,,,,,active',
        'Jamal,,01711000004,,,Ward 2,SHR,Home 20 Mbps,Sherpur POP,jamal,123456,,,,,,suspended',
    ]);
    $file = UploadedFile::fake()->createWithContent('subscribers.csv', $csv);

    $this->actingAs($owner)->post(route('subscriber-imports.store'), ['file' => $file, 'push' => '1'])->assertRedirect(route('subscriber-imports.create'));

    expect(Subscriber::query()->count())->toBe(2);
    $rahim = Subscriber::query()->where('pppoe_username', 'rahim')->sole();
    expect($rahim->phone)->toBe('01711000001')->and($rahim->status)->toBe('active')->and($rahim->expires_at->toDateString())->toBe('2027-01-14')
        ->and(Subscriber::query()->where('pppoe_username', 'jamal')->value('status'))->toBe('suspended');

    $fake = new FakeDriver('router-'.$router->id);
    expect($fake->account('rahim')->disabled)->toBeFalse()->and($fake->account('jamal')->disabled)->toBeTrue();

    $errors = session('import_result')['errors'];
    expect(array_keys($errors))->toBe([3, 4]);

    $this->actingAs($owner)->get(route('subscriber-imports.create'))->assertOk();
    $this->actingAs($owner)->get(route('subscriber-imports.template'))->assertOk()->assertDownload('subscribers-import-template.xlsx');
});

it('imports existing PPPoE secrets from a MikroTik router', function () {
    $owner = userWithRole('ISP Owner');
    $zone = Zone::factory()->create();
    $router = Router::factory()->create();
    $package = Package::factory()->create(['router_profile' => '10Mbps', 'validity_days' => 30]);
    $fallback = Package::factory()->create(['router_profile' => 'other']);
    Subscriber::factory()->create(['router_id' => $router->id, 'package_id' => $package->id, 'pppoe_username' => 'existing']);

    (new FakeDriver('router-'.$router->id))->seed([
        new NetworkAccount('existing', 'x', '10Mbps'),
        new NetworkAccount('rahim', 'p1', '10Mbps', comment: 'C00012 Abdur Rahim'),
        new NetworkAccount('karim', 'p2', '5Mbps', disabled: true),
        new NetworkAccount('skipme', 'p3', '10Mbps'),
    ]);

    $this->actingAs($owner)->get(route('subscriber-imports.create', ['router_id' => $router->id, 'service' => 'pppoe']))
        ->assertOk()->assertSee('rahim')->assertSee('karim')->assertDontSee('value="existing"', false);

    $this->actingAs($owner)->post(route('subscriber-imports.router'), [
        'router_id' => $router->id, 'service' => 'pppoe', 'zone_id' => $zone->id, 'package_id' => $fallback->id,
        'usernames' => ['rahim', 'karim', 'existing'],
    ])->assertRedirect(route('subscribers.index'));

    $rahim = Subscriber::query()->where('pppoe_username', 'rahim')->sole();
    expect($rahim->name)->toBe('Abdur Rahim')->and($rahim->package_id)->toBe($package->id)->and($rahim->status)->toBe('active')->and($rahim->sync_status)->toBe('synced')
        ->and($rahim->pppoe_password)->toBe('p1');
    $karim = Subscriber::query()->where('pppoe_username', 'karim')->sole();
    expect($karim->package_id)->toBe($fallback->id)->and($karim->status)->toBe('suspended');
    expect(Subscriber::query()->where('pppoe_username', 'skipme')->exists())->toBeFalse()
        ->and(Subscriber::query()->where('pppoe_username', 'existing')->count())->toBe(1);
});
