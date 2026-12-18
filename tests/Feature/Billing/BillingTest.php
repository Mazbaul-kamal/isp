<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Models\SubscriberPackageChange;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true, 'billing.grace_days' => 3]);
    $this->router = Router::factory()->create();
    $this->package = Package::factory()->create(['price' => 600, 'validity_days' => 30, 'router_profile' => '10Mbps']);
});

function pendingSubscriber(array $attributes = []): Subscriber
{
    return Subscriber::factory()->create([
        'router_id' => test()->router->id,
        'package_id' => test()->package->id,
        'pppoe_username' => 'user'.fake()->unique()->numberBetween(100, 999),
        'status' => Subscriber::STATUS_PENDING,
        'connection_date' => null,
        'billing_day' => null,
        'expires_at' => null,
        'monthly_discount' => 0,
        ...$attributes,
    ]);
}

it('bills the first month when a connection is activated, with discount and pending extras', function () {
    Carbon::setTestNow('2026-12-10 10:00');
    $subscriber = pendingSubscriber(['monthly_discount' => 100]);
    ConnectionRequest::factory()->create(['subscriber_id' => $subscriber->id, 'stage' => 'done', 'connection_charge' => 1000, 'charge_paid' => 600]);
    SubscriberCharge::query()->create(['subscriber_id' => $subscriber->id, 'type' => 'equipment', 'description' => 'ONU', 'amount' => 1800]);

    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);

    $invoice = Invoice::query()->with('items')->sole();
    expect($invoice->period_from->toDateString())->toBe('2026-12-10')
        ->and($invoice->period_to->toDateString())->toBe('2027-01-09')
        ->and($invoice->due_date->toDateString())->toBe('2026-12-13')
        ->and($invoice->items->pluck('type')->all())->toBe(['package', 'equipment', 'connection'])
        ->and((float) $invoice->subtotal)->toBe(2800.0)
        ->and((float) $invoice->discount)->toBe(100.0)
        ->and((float) $invoice->total)->toBe(2700.0)
        ->and($invoice->number)->toBe('INV'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT));

    $subscriber->refresh();
    expect($subscriber->expires_at->toDateString())->toBe('2027-01-09')
        ->and((float) $subscriber->balance)->toBe(-2700.0)
        ->and(SubscriberCharge::query()->sole()->invoice_id)->toBe($invoice->id)
        ->and(ConnectionRequest::query()->sole()->charge_billed_at)->not->toBeNull();

    // Running billing again the same day does not bill twice.
    app(BillingService::class)->run();
    expect(Invoice::query()->count())->toBe(1);
});

it('creates the next bill on the billing day and carries package change pro-rata', function () {
    app(SettingsService::class)->set(['billing.auto_disconnect' => false]);
    Carbon::setTestNow('2026-12-10 10:00');
    $subscriber = pendingSubscriber();
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    SubscriberPackageChange::query()->create(['subscriber_id' => $subscriber->id, 'from_price' => 600, 'to_price' => 900, 'days_remaining' => 10, 'prorata_amount' => 100]);

    Carbon::setTestNow('2027-01-09 00:30');
    expect(app(BillingService::class)->run()->invoices_created)->toBe(0);

    Carbon::setTestNow('2027-01-10 00:30');
    $run = app(BillingService::class)->run();

    expect($run->invoices_created)->toBe(1)->and((float) $run->amount)->toBe(700.0);
    $second = Invoice::query()->latest('id')->first();
    expect($second->period_from->toDateString())->toBe('2027-01-10')
        ->and($second->period_to->toDateString())->toBe('2027-02-09')
        ->and($second->items()->where('type', 'prorata')->exists())->toBeTrue()
        ->and(SubscriberPackageChange::query()->sole()->billed_at)->not->toBeNull();
});

it('pro-rates the first month when everyone is billed on the same date', function () {
    app(SettingsService::class)->set(['billing.cycle' => 'fixed_date', 'billing.fixed_day' => 1]);
    Carbon::setTestNow('2026-12-17 09:00');
    $subscriber = pendingSubscriber();

    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);

    $invoice = Invoice::query()->sole();
    expect($invoice->period_to->toDateString())->toBe('2026-12-31')
        ->and((float) $invoice->total)->toBe(round(600 * 15 / 31, 2));

    Carbon::setTestNow('2027-01-01 00:30');
    app(BillingService::class)->run();
    $next = Invoice::query()->latest('id')->first();
    expect($next->period_from->toDateString())->toBe('2027-01-01')->and($next->period_to->toDateString())->toBe('2027-01-31')
        ->and((float) $next->total)->toBe(600.0);
});

it('disconnects overdue lines and sends reminder and disconnection SMS', function () {
    Queue::fake();
    Carbon::setTestNow('2026-12-10 10:00');
    $subscriber = pendingSubscriber(['phone' => '01711000001']);
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'billing.invoice' && str_contains($job->message, '৬০০'));

    Carbon::setTestNow('2026-12-12 00:30');
    expect(app(BillingService::class)->run()->reminders_sent)->toBe(1);

    Carbon::setTestNow('2026-12-13 00:30');
    expect(app(BillingService::class)->run()->disconnected)->toBe(0);

    Carbon::setTestNow('2026-12-14 00:30');
    $run = app(BillingService::class)->run();

    expect($run->disconnected)->toBe(1)->and($subscriber->refresh()->status)->toBe(Subscriber::STATUS_EXPIRED);
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'billing.disconnect');
});

it('keeps overdue lines on when automatic disconnection is off', function () {
    app(SettingsService::class)->set(['billing.auto_disconnect' => false]);
    Carbon::setTestNow('2026-12-10 10:00');
    $subscriber = pendingSubscriber();
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);

    Carbon::setTestNow('2026-12-20 00:30');
    app(BillingService::class)->run();

    expect($subscriber->refresh()->status)->toBe(Subscriber::STATUS_ACTIVE);
});

it('disables the router account when a line is disconnected for an unpaid bill', function () {
    Carbon::setTestNow('2026-12-10 10:00');
    $subscriber = pendingSubscriber(['pppoe_username' => 'karim']);
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    $router = new FakeDriver('router-'.$this->router->id);
    expect($router->account('karim')?->disabled)->toBeFalse();

    Carbon::setTestNow('2026-12-15 00:30');
    app(BillingService::class)->run();

    expect($router->account('karim')?->disabled)->toBeTrue();
});

it('cancels an invoice and puts its extra charges back for the next bill', function () {
    Carbon::setTestNow('2026-12-10 10:00');
    $owner = userWithRole('ISP Owner');
    $subscriber = pendingSubscriber();
    SubscriberCharge::query()->create(['subscriber_id' => $subscriber->id, 'type' => 'equipment', 'description' => 'Router', 'amount' => 1500]);
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    $invoice = Invoice::query()->sole();

    $this->actingAs($owner)->post(route('invoices.void', $invoice), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($owner)->post(route('invoices.void', $invoice), ['reason' => 'Wrong package'])->assertRedirect(route('invoices.show', $invoice));

    expect($invoice->refresh()->status)->toBe(Invoice::STATUS_VOID)
        ->and(SubscriberCharge::query()->sole()->invoice_id)->toBeNull()
        ->and((float) $subscriber->refresh()->balance)->toBe(0.0)
        ->and($subscriber->expires_at->toDateString())->toBe('2026-12-09');

    // Generating again re-bills the same period with the charge.
    $this->actingAs($owner)->post(route('invoices.generate', $subscriber))->assertRedirect();
    $again = Invoice::query()->latest('id')->first();
    expect($again->id)->not->toBe($invoice->id)
        ->and($again->period_from->toDateString())->toBe('2026-12-10')
        ->and((float) $again->total)->toBe(2100.0);
});

it('shows invoice pages and the PDF', function () {
    Carbon::setTestNow('2026-12-10 10:00');
    $owner = userWithRole('ISP Owner');
    $subscriber = pendingSubscriber();
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    $invoice = Invoice::query()->sole();

    $this->actingAs($owner)->get(route('invoices.index'))->assertOk()->assertSee(__('Billed this month'));
    $this->actingAs($owner)->getJson(route('invoices.index', ['draw' => 1, 'filters' => ['status' => 'open']]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($owner)->get(route('invoices.show', $invoice))->assertOk()->assertSee($invoice->number);
    $this->actingAs($owner)->get(route('invoices.pdf', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($owner)->get(route('subscribers.show', [$subscriber, 'tab' => 'billing']))->assertOk()->assertSee($invoice->number);
    $this->actingAs($owner)->get(route('billing-runs.index'))->assertOk();
    $this->actingAs($owner)->post(route('billing-runs.store'))->assertRedirect(route('billing-runs.index'));
});

it('limits billing pages by permission', function () {
    $collector = userWithRole('Collector');
    $technician = userWithRole('Technician');
    $subscriber = pendingSubscriber();

    $this->actingAs($technician)->get(route('invoices.index'))->assertForbidden();
    $this->actingAs($technician)->get(route('payments.create', $subscriber))->assertForbidden();
    $this->actingAs($collector)->get(route('payments.create', $subscriber))->assertOk();
    $this->actingAs($collector)->post(route('billing-runs.store'))->assertForbidden();
});
