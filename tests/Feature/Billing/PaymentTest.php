<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\LedgerEntry;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true, 'billing.grace_days' => 3]);
    Carbon::setTestNow('2026-12-10 10:00');
    $this->router = Router::factory()->create();
    $this->package = Package::factory()->create(['price' => 600, 'validity_days' => 30, 'router_profile' => '10Mbps']);
    $this->subscriber = Subscriber::factory()->create([
        'router_id' => $this->router->id,
        'package_id' => $this->package->id,
        'pppoe_username' => 'rahim',
        'phone' => '01711000001',
        'status' => Subscriber::STATUS_PENDING,
        'connection_date' => null,
        'billing_day' => null,
        'expires_at' => null,
        'monthly_discount' => 0,
    ]);
    app(SubscriberService::class)->changeStatus($this->subscriber, Subscriber::STATUS_ACTIVE);
    $this->owner = userWithRole('ISP Owner');
});

it('receives a partial then full payment against the bill and keeps the ledger', function () {
    Queue::fake();
    $invoice = Invoice::query()->sole();

    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => '২০০', 'method' => 'cash'])
        ->assertRedirect(route('subscribers.show', [$this->subscriber, 'tab' => 'billing']))->assertSessionHas('success');

    expect($invoice->refresh()->status)->toBe(Invoice::STATUS_PARTIAL)->and((float) $invoice->due)->toBe(400.0);

    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 500, 'method' => 'cash']);

    expect($invoice->refresh()->status)->toBe(Invoice::STATUS_PAID)
        ->and((float) $this->subscriber->refresh()->balance)->toBe(100.0)
        ->and(LedgerEntry::query()->where('subscriber_id', $this->subscriber->id)->pluck('balance_after')->map(fn ($v) => (float) $v)->all())->toBe([-600.0, -400.0, 100.0])
        ->and(Payment::query()->first()->receipt_no)->toBe('RCP'.str_pad((string) Payment::query()->first()->id, 6, '0', STR_PAD_LEFT));

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'billing.payment' && $job->to === '01711000001');
});

it('uses advance credit on the next bill', function () {
    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 1000, 'method' => 'cash']);

    Carbon::setTestNow('2027-01-10 00:30');
    app(BillingService::class)->run();

    $next = Invoice::query()->latest('id')->first();
    expect((float) $next->paid)->toBe(400.0)->and($next->status)->toBe(Invoice::STATUS_PARTIAL)
        ->and((float) $this->subscriber->refresh()->balance)->toBe(-200.0);
});

it('requires a unique transaction ID for mobile wallet payments', function () {
    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'bkash'])
        ->assertSessionHasErrors('trx_id');

    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 300, 'method' => 'bkash', 'trx_id' => 'abc123xyz', 'sender_number' => '01811000000'])
        ->assertSessionHasNoErrors();
    expect(Payment::query()->sole()->trx_id)->toBe('ABC123XYZ');

    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 300, 'method' => 'bkash', 'trx_id' => 'ABC123XYZ'])
        ->assertSessionHasErrors('trx_id');
});

it('turns a disconnected line back on once the overdue bill is paid, adding the reconnection fee', function () {
    app(SettingsService::class)->set(['billing.reconnection_fee' => 100]);
    Carbon::setTestNow('2026-12-15 00:30');
    app(BillingService::class)->run();
    expect($this->subscriber->refresh()->status)->toBe(Subscriber::STATUS_EXPIRED);

    Carbon::setTestNow('2026-12-16 11:00');
    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'cash']);

    expect($this->subscriber->refresh()->status)->toBe(Subscriber::STATUS_ACTIVE)
        ->and((new FakeDriver('router-'.$this->router->id))->account('rahim')?->disabled)->toBeFalse()
        ->and(SubscriberCharge::query()->sole()->type)->toBe('reconnection')
        ->and(Invoice::query()->count())->toBe(1);
});

it('cancels a payment and makes the bill due again', function () {
    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'cash']);
    $payment = Payment::query()->sole();

    $this->actingAs($this->owner)->get(route('payments.void.form', $payment))->assertOk();
    $this->actingAs($this->owner)->post(route('payments.void', $payment), ['reason' => 'Wrong subscriber'])->assertRedirect();

    expect($payment->refresh()->status)->toBe(Payment::STATUS_VOID)
        ->and(Invoice::query()->sole()->status)->toBe(Invoice::STATUS_UNPAID)
        ->and((float) $this->subscriber->refresh()->balance)->toBe(-600.0);
});

it('lists payments and adds one-off charges', function () {
    $this->actingAs($this->owner)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'cash']);

    $this->actingAs($this->owner)->get(route('payments.index'))->assertOk()->assertSee(__('Received today'));
    $this->actingAs($this->owner)->getJson(route('payments.index', ['draw' => 1, 'search' => ['value' => $this->subscriber->code]]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1);

    $this->actingAs($this->owner)->get(route('charges.create', $this->subscriber))->assertOk();
    $this->actingAs($this->owner)->post(route('charges.store', $this->subscriber), ['type' => 'equipment', 'description' => 'ONU', 'amount' => '১২০০'])
        ->assertSessionHasNoErrors();
    $charge = SubscriberCharge::query()->sole();
    expect((float) $charge->amount)->toBe(1200.0);

    $this->actingAs($this->owner)->delete(route('charges.destroy', $charge))->assertRedirect();
    expect(SubscriberCharge::query()->count())->toBe(0)->and(SubscriberCharge::withTrashed()->count())->toBe(1);
});
