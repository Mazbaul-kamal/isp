<?php

use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\NetworkSyncLog;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true]);
    $this->zone = Zone::factory()->create();
    $this->router = Router::factory()->create();
    $this->package = Package::factory()->create(['price' => 500, 'router_profile' => '10Mbps', 'download_mbps' => 10, 'upload_mbps' => 10, 'validity_days' => 30]);
});

function fakeRouter(Router $router): FakeDriver
{
    return new FakeDriver('router-'.$router->id);
}

function subscriberPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Abdur Rahim',
        'name_bn' => 'আব্দুর রহিম',
        'phone' => '০১৭১১-০০০০০১',
        'nid' => '1234567890',
        'address' => 'House 12, Sherpur Bazar',
        'zone_id' => test()->zone->id,
        'package_id' => test()->package->id,
        'router_id' => test()->router->id,
        'pppoe_username' => 'Rahim',
        'pppoe_password' => 'secret1',
    ], $overrides);
}

it('shows subscriber pages by permission', function () {
    $owner = userWithRole('ISP Owner');
    $collector = userWithRole('Collector');
    $subscriber = Subscriber::factory()->active()->create();

    foreach (['subscribers.index', 'subscribers.create', 'connections.index', 'connections.create', 'subscriber-imports.create', 'sync-logs.index'] as $name) {
        $this->actingAs($owner)->get(route($name))->assertOk();
    }
    $this->actingAs($owner)->get(route('subscribers.show', $subscriber))->assertOk()->assertSee($subscriber->code);
    $this->actingAs($owner)->get(route('subscribers.edit', $subscriber))->assertOk();

    $this->actingAs($collector)->get(route('subscribers.index'))->assertOk();
    $this->actingAs($collector)->get(route('subscribers.show', $subscriber))->assertOk()->assertDontSee($subscriber->pppoe_password);
    $this->actingAs($collector)->get(route('subscribers.create'))->assertForbidden();
    $this->actingAs($collector)->get(route('sync-logs.index'))->assertForbidden();
    $this->actingAs($collector)->patch(route('subscribers.status', $subscriber), ['status' => 'suspended', 'reason' => 'x'])->assertForbidden();
});

it('adds a subscriber with KYC files and activates the PPPoE account on the router', function () {
    Storage::fake('local');
    $owner = userWithRole('ISP Owner');

    $this->actingAs($owner)->post(route('subscribers.store'), subscriberPayload([
        'activate' => '1',
        'photo' => UploadedFile::fake()->image('photo.jpg'),
        'nid_files' => [UploadedFile::fake()->image('nid-front.jpg'), UploadedFile::fake()->createWithContent('nid-back.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")],
    ]))->assertRedirect()->assertSessionHas('success');

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->code)->toBe('C'.str_pad((string) $subscriber->id, 5, '0', STR_PAD_LEFT))
        ->and($subscriber->phone)->toBe('01711000001')
        ->and($subscriber->pppoe_username)->toBe('rahim')
        ->and($subscriber->status)->toBe(Subscriber::STATUS_ACTIVE)
        ->and($subscriber->expires_at->toDateString())->toBe($subscriber->invoices()->sole()->period_to->toDateString())
        ->and($subscriber->billing_day)->toBe(min(28, today()->day))
        ->and($subscriber->sync_status)->toBe('synced')
        ->and($subscriber->getMedia('photo'))->toHaveCount(1)
        ->and($subscriber->getMedia('nid'))->toHaveCount(2);

    $account = fakeRouter($this->router)->account('rahim');
    expect($account->password)->toBe('secret1')->and($account->profile)->toBe('10Mbps')->and($account->disabled)->toBeFalse();
    expect(NetworkSyncLog::query()->sole()->status)->toBe('success');

    $photo = $subscriber->getFirstMedia('photo');
    $nid = $subscriber->getFirstMedia('nid');
    $this->actingAs(userWithRole('Collector'))->get(route('subscribers.media', [$subscriber, $photo]))->assertOk();
    $this->actingAs(userWithRole('Collector'))->get(route('subscribers.media', [$subscriber, $nid]))->assertForbidden();
    $this->actingAs($owner)->get(route('subscribers.media', [$subscriber, $nid]))->assertOk();
});

it('keeps a new subscriber pending and off the router until activated', function () {
    $owner = userWithRole('ISP Owner');

    $this->actingAs($owner)->post(route('subscribers.store'), subscriberPayload(['pppoe_password' => '', 'monthly_discount' => '', 'billing_day' => '']))->assertRedirect();

    $subscriber = Subscriber::query()->sole();
    expect($subscriber->status)->toBe(Subscriber::STATUS_PENDING)
        ->and($subscriber->pppoe_password)->toMatch('/^\d{6}$/')
        ->and((float) $subscriber->monthly_discount)->toBe(0.0)
        ->and(fakeRouter($this->router)->accounts())->toBe([]);

    $this->actingAs($owner)->patchJson(route('subscribers.status', $subscriber), ['status' => 'active'])->assertOk();
    expect(fakeRouter($this->router)->account('rahim'))->not->toBeNull();
});

it('validates subscriber input', function () {
    $owner = userWithRole('ISP Owner');
    Subscriber::factory()->create(['router_id' => $this->router->id, 'pppoe_username' => 'rahim']);
    $static = Package::factory()->create(['connection_type' => 'static', 'router_profile' => null]);

    $this->actingAs($owner)->post(route('subscribers.store'), subscriberPayload(['phone' => '0123', 'nid' => '12345', 'onu_mac' => 'zz']))
        ->assertSessionHasErrors(['phone', 'nid', 'onu_mac', 'pppoe_username']);

    $this->actingAs($owner)->post(route('subscribers.store'), subscriberPayload(['package_id' => $static->id, 'pppoe_username' => '', 'static_ip' => '']))
        ->assertSessionHasErrors(['static_ip'])->assertSessionDoesntHaveErrors(['pppoe_username']);

    $this->actingAs($owner)->post(route('subscribers.store'), subscriberPayload(['router_id' => '', 'activate' => '1']))
        ->assertSessionHasErrors(['router_id']);
});

it('suspends, resumes on schedule and terminates on the router', function () {
    $owner = userWithRole('ISP Owner');
    $subscriber = Subscriber::factory()->active()->create(['router_id' => $this->router->id, 'package_id' => $this->package->id, 'pppoe_username' => 'karim']);
    fakeRouter($this->router)->upsertAccount(new NetworkAccount('karim', 'x', '10Mbps'));

    $this->actingAs($owner)->patchJson(route('subscribers.status', $subscriber), ['status' => 'suspended'])->assertJsonValidationErrors('reason');
    $this->actingAs($owner)->patchJson(route('subscribers.status', $subscriber), ['status' => 'suspended', 'reason' => 'Travelling', 'suspended_until' => today()->addDays(5)->toDateString()])->assertOk();

    expect($subscriber->fresh()->status)->toBe('suspended')
        ->and(fakeRouter($this->router)->account('karim')->disabled)->toBeTrue()
        ->and($subscriber->statusLogs()->first()->reason)->toBe('Travelling');

    $this->travelTo(today()->addDays(5)->setTime(1, 0));
    $this->artisan('subscribers:resume-suspended')->assertSuccessful();
    expect($subscriber->fresh()->status)->toBe('active')->and(fakeRouter($this->router)->account('karim')->disabled)->toBeFalse();

    $this->actingAs($owner)->patchJson(route('subscribers.status', $subscriber), ['status' => 'terminated', 'reason' => 'Left the area'])->assertOk();
    expect($subscriber->fresh()->status)->toBe('terminated')->and(fakeRouter($this->router)->account('karim'))->toBeNull();

    $this->actingAs($owner)->patchJson(route('subscribers.status', $subscriber), ['status' => 'suspended', 'reason' => 'x'])->assertUnprocessable();

    $this->actingAs($owner)->delete(route('subscribers.destroy', $subscriber))->assertRedirect(route('subscribers.index'));
    $this->assertSoftDeleted($subscriber);
});

it('refuses to delete a live connection', function () {
    $subscriber = Subscriber::factory()->active()->create();

    $this->actingAs(userWithRole('ISP Owner'))->delete(route('subscribers.destroy', $subscriber))->assertSessionHas('error');
    $this->assertNotSoftDeleted($subscriber);
});

it('changes package with a pro-rata amount and pushes the new profile', function () {
    $owner = userWithRole('ISP Owner');
    $subscriber = Subscriber::factory()->active()->create(['router_id' => $this->router->id, 'package_id' => $this->package->id, 'pppoe_username' => 'karim', 'expires_at' => today()->addDays(15)]);
    $faster = Package::factory()->create(['price' => 800, 'router_profile' => '20Mbps']);

    $this->actingAs($owner)->getJson(route('subscribers.package.quote', [$subscriber, 'package_id' => $faster->id]))
        ->assertOk()->assertJsonPath('amount', 150)->assertJsonPath('days', 15);

    $this->actingAs($owner)->postJson(route('subscribers.package', $subscriber), ['package_id' => $faster->id, 'note' => 'Upgrade'])->assertOk();

    $change = $subscriber->packageChanges()->sole();
    expect((float) $change->prorata_amount)->toBe(150.0)
        ->and($subscriber->fresh()->package_id)->toBe($faster->id)
        ->and(fakeRouter($this->router)->account('karim')->profile)->toBe('20Mbps');

    $this->actingAs($owner)->postJson(route('subscribers.package', $subscriber), ['package_id' => $faster->id])->assertJsonValidationErrors('package_id');
});

it('shifts a connection and moves the account when the router changes', function () {
    $owner = userWithRole('ISP Owner');
    $subscriber = Subscriber::factory()->active()->create(['router_id' => $this->router->id, 'package_id' => $this->package->id, 'pppoe_username' => 'karim', 'address' => 'Old road']);
    $this->actingAs($owner)->post(route('subscribers.sync', $subscriber));
    $newZone = Zone::factory()->create();
    $newRouter = Router::factory()->create();

    $this->actingAs($owner)->postJson(route('subscribers.shift', $subscriber), ['address' => 'New road 5', 'zone_id' => $newZone->id, 'router_id' => $newRouter->id, 'charge' => '৩০০'])->assertOk();

    $shift = $subscriber->shifts()->sole();
    expect($shift->from_address)->toBe('Old road')->and((float) $shift->charge)->toBe(300.0)
        ->and($subscriber->fresh()->zone_id)->toBe($newZone->id)
        ->and(fakeRouter($this->router)->account('karim'))->toBeNull()
        ->and(fakeRouter($newRouter)->account('karim'))->not->toBeNull();
});

it('records router failures for retry instead of failing the request', function () {
    app(SettingsService::class)->set(['network.demo_mode' => false, 'network.api_timeout' => 2]);
    $owner = userWithRole('ISP Owner');
    $router = Router::factory()->create(['host' => '127.0.0.1', 'api_port' => 1]);
    $subscriber = Subscriber::factory()->active()->create(['router_id' => $router->id, 'package_id' => $this->package->id]);

    $this->actingAs($owner)->post(route('subscribers.sync', $subscriber))->assertSessionHas('success');

    $log = NetworkSyncLog::query()->sole();
    expect($log->status)->toBe('retrying')->and($log->error)->not->toBeEmpty()->and($subscriber->fresh()->sync_status)->toBe('pending');

    $log->update(['status' => 'failed']);
    app(SettingsService::class)->set(['network.demo_mode' => true]);
    $this->actingAs($owner)->post(route('sync-logs.retry', $log))->assertSessionHas('success');
    expect($log->fresh()->status)->toBe('success')->and($subscriber->fresh()->sync_status)->toBe('synced');

    $this->actingAs($owner)->getJson(route('sync-logs.index', ['draw' => 1]))->assertOk()->assertJsonPath('recordsTotal', 1);
});

it('lists subscribers with search, filters and the zone switcher', function () {
    $owner = userWithRole('ISP Owner');
    $child = Zone::factory()->create(['parent_id' => $this->zone->id]);
    Subscriber::factory()->create(['name' => 'Rahim Uddin', 'zone_id' => $child->id, 'phone' => '01711111111']);
    Subscriber::factory()->active()->create(['name' => 'Karim Mia']);

    $this->actingAs($owner)->getJson(route('subscribers.index', ['draw' => 1, 'search' => ['value' => '০১৭১১১১১১১১']]))
        ->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($owner)->getJson(route('subscribers.index', ['draw' => 1, 'filters' => ['status' => 'active']]))
        ->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($owner)->getJson(route('subscribers.index', ['draw' => 1, 'filters' => ['zone_id' => $this->zone->id]]))
        ->assertJsonPath('recordsFiltered', 1);

    $this->actingAs($owner)->post(route('zones.switch'), ['zone_id' => $this->zone->id])->assertRedirect();
    $this->actingAs($owner)->getJson(route('subscribers.index', ['draw' => 1]))->assertJsonPath('recordsTotal', 1);
    $this->actingAs($owner)->post(route('zones.switch'), ['zone_id' => ''])->assertRedirect();
    $this->actingAs($owner)->getJson(route('subscribers.index', ['draw' => 1]))->assertJsonPath('recordsTotal', 2);

    $this->actingAs($owner)->get(route('subscribers.index', ['export' => 'xlsx']))->assertOk();
});
