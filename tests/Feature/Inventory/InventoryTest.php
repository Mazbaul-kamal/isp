<?php

use App\Modules\Core\Services\SettingsService;
use App\Modules\Inventory\Models\InventoryHolding;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventorySerial;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true]);
    $this->admin = userWithRole('Manager');
    $this->tech = userWithRole('Technician', ['name' => 'Rafiq Tech']);
    $this->subscriber = Subscriber::factory()->create([
        'zone_id' => Zone::factory()->create()->id,
        'router_id' => Router::factory()->create()->id,
        'package_id' => Package::factory()->create()->id,
        'status' => Subscriber::STATUS_ACTIVE,
    ]);
});

function serialIds(InventoryItem $item, string ...$serials): array
{
    return InventorySerial::query()->where('item_id', $item->id)->whereIn('serial', $serials)->pluck('id')->all();
}

it('adds items and lists them with stock value and low stock filter', function () {
    $this->actingAs($this->admin)->postJson(route('inventory.items.store'), [
        'name' => 'Huawei ONU', 'category' => 'onu', 'unit' => 'pcs', 'track_serial' => '1', 'unit_cost' => '১৪৫০', 'low_stock_level' => '5', 'is_active' => '1',
    ])->assertOk();

    $item = InventoryItem::query()->where('name', 'Huawei ONU')->sole();
    expect($item->track_serial)->toBeTrue()->and($item->unit_cost)->toBe('1450.00')->and($item->isLowStock())->toBeTrue();

    $this->actingAs($this->admin)->get(route('inventory.items.index'))->assertOk()->assertSee(__('Low stock'));
    $this->actingAs($this->admin)->getJson(route('inventory.items.index', ['draw' => 1, 'filters' => ['stock' => 'low']]))->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($this->admin)->get(route('inventory.items.show', $item))->assertOk()->assertSee('Huawei ONU');
});

it('receives serial stock, issues it to a technician who installs it at a subscriber', function () {
    $onu = InventoryItem::factory()->onu()->create();

    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-in.store', $onu), [
        'serial_list' => "hwtc0001, 48-57-02-aa-bb-01\nHWTC0002\nHWTC0003", 'reason' => 'purchase', 'unit_cost' => '1500', 'reference' => 'INV-77',
    ])->assertOk()->assertJsonPath('redirect', route('inventory.items.show', $onu));

    $onu->refresh();
    expect($onu->stock_qty)->toBe(3)->and($onu->unit_cost)->toBe('1500.00')
        ->and(InventorySerial::query()->where('serial', 'HWTC0001')->value('mac'))->toBe('48:57:02:AA:BB:01');

    // Duplicate serials are refused and nothing is added.
    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-in.store', $onu), ['serial_list' => "HWTC0004\nHWTC0002", 'reason' => 'purchase'])
        ->assertStatus(422)->assertJsonPath('message', __('Serial :serial is already in the system.', ['serial' => 'HWTC0002']));
    expect($onu->refresh()->stock_qty)->toBe(3);

    $this->actingAs($this->admin)->postJson(route('inventory.items.issue.store', $onu), [
        'target' => 'technician', 'user_id' => $this->tech->id, 'serials' => serialIds($onu, 'HWTC0001', 'HWTC0002'),
    ])->assertOk();

    expect($onu->refresh()->stock_qty)->toBe(1)
        ->and(InventoryHolding::query()->where('user_id', $this->tech->id)->value('qty'))->toBe(2)
        ->and(InventorySerial::query()->where('serial', 'HWTC0001')->first()->holder_id)->toBe($this->tech->id);

    // The technician sees and installs one at the subscriber from the app.
    $this->actingAs($this->tech)->get(route('technician.stock'))->assertOk()->assertSee('HWTC0001');
    $this->actingAs($this->tech)->get(route('technician.stock.use', ['subscriber' => $this->subscriber->id]))->assertOk()->assertSee($this->subscriber->name);
    $this->actingAs($this->tech)->post(route('technician.stock.install'), [
        'item_id' => $onu->id, 'subscriber_id' => $this->subscriber->id, 'serials' => serialIds($onu, 'HWTC0001'),
    ])->assertRedirect(route('technician.stock'));

    $installed = InventorySerial::query()->where('serial', 'HWTC0001')->first();
    expect($installed->status)->toBe(InventorySerial::STATUS_INSTALLED)
        ->and($installed->subscriber_id)->toBe($this->subscriber->id)
        ->and($installed->holder_id)->toBeNull()
        ->and(InventoryHolding::query()->where('user_id', $this->tech->id)->value('qty'))->toBe(1);

    // A serial in the store (not carried) cannot be installed by the technician.
    $this->actingAs($this->tech)->post(route('technician.stock.install'), [
        'item_id' => $onu->id, 'subscriber_id' => $this->subscriber->id, 'serials' => serialIds($onu, 'HWTC0003'),
    ])->assertSessionHas('error', __('Only serials you are carrying can be installed.'));

    $this->actingAs($this->admin)->get(route('subscribers.show', [$this->subscriber, 'tab' => 'equipment']))->assertOk()->assertSee('HWTC0001');
    $this->actingAs($this->admin)->getJson(route('inventory.serials.index', ['draw' => 1, 'search' => ['value' => 'HWTC0001']]))->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($this->admin)->getJson(route('inventory.movements.index', ['draw' => 1, 'filters' => ['type' => 'install']]))->assertOk()->assertJsonPath('recordsFiltered', 1);
});

it('takes a faulty ONU back from a subscriber, repairs it and writes another off', function () {
    $onu = InventoryItem::factory()->onu()->create();
    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-in.store', $onu), ['serial_list' => "SN1\nSN2", 'reason' => 'opening'])->assertOk();
    $this->actingAs($this->admin)->postJson(route('inventory.items.issue.store', $onu), ['target' => 'subscriber', 'subscriber_id' => $this->subscriber->id, 'serials' => serialIds($onu, 'SN1')])->assertOk();

    $this->actingAs($this->admin)->postJson(route('inventory.items.return.store', $onu), ['serials' => serialIds($onu, 'SN1'), 'faulty' => '1', 'note' => 'Power LED off'])->assertOk();

    $sn1 = InventorySerial::query()->where('serial', 'SN1')->first();
    expect($sn1->status)->toBe(InventorySerial::STATUS_FAULTY)->and($sn1->subscriber_id)->toBeNull()
        ->and($onu->refresh()->stock_qty)->toBe(1)
        ->and(StockMovement::query()->where('type', 'return')->first()->subscriber_id)->toBe($this->subscriber->id);

    $this->actingAs($this->admin)->post(route('inventory.serials.repair', $sn1))->assertRedirect();
    expect($sn1->refresh()->status)->toBe(InventorySerial::STATUS_IN_STOCK)->and($onu->refresh()->stock_qty)->toBe(2);

    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-out.store', $onu), ['serials' => serialIds($onu, 'SN2'), 'reason' => 'lost'])->assertJsonValidationErrors('note');
    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-out.store', $onu), ['serials' => serialIds($onu, 'SN2'), 'reason' => 'lost', 'note' => 'Lost in transit'])->assertOk();

    expect(InventorySerial::query()->where('serial', 'SN2')->value('status'))->toBe(InventorySerial::STATUS_WRITTEN_OFF)
        ->and($onu->refresh()->stock_qty)->toBe(1)
        ->and(StockMovement::query()->latest('id')->first()->store_after)->toBe(1);
});

it('moves cable by quantity and never lets stock go negative', function () {
    $cable = InventoryItem::factory()->cable()->create();
    $this->actingAs($this->admin)->postJson(route('inventory.items.stock-in.store', $cable), ['qty' => '১০০০', 'reason' => 'purchase'])->assertOk();
    expect($cable->refresh()->stock_qty)->toBe(1000);

    $this->actingAs($this->admin)->postJson(route('inventory.items.issue.store', $cable), ['target' => 'technician', 'user_id' => $this->tech->id, 'qty' => 1200])
        ->assertStatus(422)->assertJsonPath('message', __('Only :qty :unit in the store.', ['qty' => Format::number(1000), 'unit' => __('m')]));

    $this->actingAs($this->admin)->postJson(route('inventory.items.issue.store', $cable), ['target' => 'technician', 'user_id' => $this->tech->id, 'qty' => 300])->assertOk();

    $this->actingAs($this->tech)->post(route('technician.stock.install'), ['item_id' => $cable->id, 'subscriber_id' => $this->subscriber->id, 'qty' => 400])
        ->assertSessionHas('error');
    $this->actingAs($this->tech)->post(route('technician.stock.install'), ['item_id' => $cable->id, 'subscriber_id' => $this->subscriber->id, 'qty' => 120])->assertRedirect();

    // 180 m left with the technician; 50 m comes back, 10 m is recovered from the customer.
    $this->actingAs($this->admin)->postJson(route('inventory.items.return.store', $cable), ['source' => 'technician', 'user_id' => $this->tech->id, 'qty' => 50])->assertOk();
    $this->actingAs($this->admin)->postJson(route('inventory.items.return.store', $cable), ['source' => 'subscriber', 'subscriber_id' => $this->subscriber->id, 'qty' => 500])->assertStatus(422);
    $this->actingAs($this->admin)->postJson(route('inventory.items.return.store', $cable), ['source' => 'subscriber', 'subscriber_id' => $this->subscriber->id, 'qty' => 10])->assertOk();

    expect($cable->refresh()->stock_qty)->toBe(760)
        ->and(InventoryHolding::query()->where('user_id', $this->tech->id)->value('qty'))->toBe(130);

    $this->actingAs($this->admin)->get(route('subscribers.show', [$this->subscriber, 'tab' => 'equipment']))->assertOk()->assertSee(Format::number(110));
    $this->actingAs($this->admin)->get(route('inventory.holdings'))->assertOk()->assertSee('Rafiq Tech');

    // Unit and serial tracking are locked once there is history; an item with stock cannot be deleted.
    $this->actingAs($this->admin)->putJson(route('inventory.items.update', $cable), ['name' => $cable->name, 'category' => 'cable', 'unit' => 'pcs', 'is_active' => '1'])->assertJsonValidationErrors('unit');
    $this->actingAs($this->admin)->deleteJson(route('inventory.items.destroy', $cable))->assertStatus(422);
});

it('keeps inventory pages behind permissions and the module switch', function () {
    $item = InventoryItem::factory()->create();

    $this->actingAs($this->tech)->get(route('inventory.items.index'))->assertForbidden();
    $this->actingAs($this->tech)->get(route('inventory.items.stock-in', $item))->assertForbidden();
    $this->actingAs($this->tech)->postJson(route('inventory.items.issue.store', $item), ['target' => 'technician', 'user_id' => $this->tech->id, 'qty' => 1])->assertForbidden();
    $this->actingAs(userWithRole('Collector'))->get(route('technician.stock'))->assertForbidden();

    app(SettingsService::class)->set(['modules.disabled' => ['inventory']]);
    $this->actingAs($this->admin)->get(route('inventory.items.index'))->assertNotFound();
    $this->actingAs($this->tech)->get(route('technician.stock'))->assertNotFound();
    $this->actingAs($this->tech)->get(route('technician.home'))->assertOk()->assertDontSee(route('technician.stock'));
});
