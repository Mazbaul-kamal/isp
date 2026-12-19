<?php

use App\Modules\Billing\Models\CollectorSubmission;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true, 'billing.grace_days' => 3]);
    Carbon::setTestNow('2026-12-10 10:00');
    $this->zone = Zone::factory()->create();
    $this->otherZone = Zone::factory()->create();
    $this->router = Router::factory()->create();
    $this->package = Package::factory()->create(['price' => 600, 'validity_days' => 30, 'router_profile' => '10Mbps']);
    $this->subscriber = activeBilledSubscriber($this->zone, 'rahim');
    $this->collector = userWithRole('Collector');
    $this->collector->zones()->attach($this->zone);
    $this->officer = userWithRole('Billing Officer');
});

function activeBilledSubscriber(Zone $zone, string $username): Subscriber
{
    $subscriber = Subscriber::factory()->create([
        'zone_id' => $zone->id,
        'router_id' => test()->router->id,
        'package_id' => test()->package->id,
        'pppoe_username' => $username,
        'phone' => '01711000001',
        'status' => Subscriber::STATUS_PENDING,
        'connection_date' => null,
        'billing_day' => null,
        'expires_at' => null,
        'monthly_discount' => 0,
    ]);
    app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);

    return $subscriber->refresh();
}

it('lets a collector see only their areas and collect cash', function () {
    $elsewhere = activeBilledSubscriber($this->otherZone, 'karim');

    $this->actingAs($this->collector)->get(route('dashboard'))->assertRedirect(route('collector.home'));
    $this->actingAs($this->collector)->get(route('collector.home'))->assertOk()->assertSee($this->zone->name);
    $this->actingAs($this->collector)->get(route('collector.dues'))->assertOk()->assertSee($this->subscriber->name)->assertDontSee($elsewhere->name);
    $this->actingAs($this->collector)->get(route('collector.subscriber', $elsewhere))->assertNotFound();
    $this->actingAs($this->collector)->get(route('collector.subscriber', $this->subscriber))->assertOk();

    $response = $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), ['amount' => 600, 'method' => 'cash']);

    $payment = Payment::query()->sole();
    $response->assertRedirect(route('collector.payment', $payment));
    expect($payment->status)->toBe(Payment::STATUS_VERIFIED)->and($payment->source)->toBe('collector')
        ->and($this->subscriber->invoices()->sole()->status)->toBe(Invoice::STATUS_PAID);

    $this->actingAs($this->collector)->get(route('collector.payment', $payment))->assertOk();
    $this->actingAs($this->collector)->get(route('payments.receipt', [$payment, 'paper' => 'thermal']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($this->collector)->post(route('collector.sms', $payment))->assertSessionHas('success');
});

it('finds any subscriber in the area by search, even with nothing due', function () {
    $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), ['amount' => 600, 'method' => 'cash']);

    $this->actingAs($this->collector)->get(route('collector.dues'))->assertDontSee($this->subscriber->name);
    $this->actingAs($this->collector)->get(route('collector.dues', ['q' => $this->subscriber->code]))->assertOk()->assertSee($this->subscriber->name);
});

it('sends wallet payments taken by a collector to the verification queue', function () {
    $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), [
        'amount' => 600, 'method' => 'bkash', 'trx_id' => 'BK123', 'sender_number' => '01811000000',
    ]);

    $payment = Payment::query()->sole();
    expect($payment->status)->toBe(Payment::STATUS_PENDING)
        ->and(Invoice::query()->sole()->status)->toBe(Invoice::STATUS_UNPAID)
        ->and((float) $this->subscriber->refresh()->balance)->toBe(-600.0);

    $this->actingAs($this->collector)->get(route('payments.verification'))->assertForbidden();
    $this->actingAs($this->officer)->get(route('payments.verification'))->assertOk();
    $this->actingAs($this->officer)->getJson(route('payments.verification', ['draw' => 1]))->assertOk()->assertJsonPath('recordsFiltered', 1);

    $this->actingAs($this->officer)->post(route('payments.verify', $payment))->assertRedirect();

    expect($payment->refresh()->status)->toBe(Payment::STATUS_VERIFIED)
        ->and($payment->verified_by)->toBe($this->officer->id)
        ->and(Invoice::query()->sole()->status)->toBe(Invoice::STATUS_PAID);
});

it('reconnects an expired line when its wallet payment is verified', function () {
    Carbon::setTestNow('2026-12-15 00:30');
    app(BillingService::class)->run();
    expect($this->subscriber->refresh()->status)->toBe(Subscriber::STATUS_EXPIRED);

    $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), ['amount' => 600, 'method' => 'nagad', 'trx_id' => 'NG777']);
    expect($this->subscriber->refresh()->status)->toBe(Subscriber::STATUS_EXPIRED);

    $this->actingAs($this->officer)->post(route('payments.verify', Payment::query()->sole()));
    expect($this->subscriber->refresh()->status)->toBe(Subscriber::STATUS_ACTIVE);
});

it('rejects a wallet payment with a reason', function () {
    $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), ['amount' => 600, 'method' => 'bkash', 'trx_id' => 'FAKE1']);
    $payment = Payment::query()->sole();

    $this->actingAs($this->officer)->get(route('payments.reject.form', $payment))->assertOk();
    $this->actingAs($this->officer)->post(route('payments.reject', $payment), ['reason' => 'Not found in merchant app'])->assertRedirect();

    expect($payment->refresh()->status)->toBe(Payment::STATUS_REJECTED)->and($payment->reject_reason)->toBe('Not found in merchant app')
        ->and((float) $this->subscriber->refresh()->balance)->toBe(-600.0);
});

it('verifies wallet payments at once when taken by someone who can verify', function () {
    $this->actingAs($this->officer)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'bkash', 'trx_id' => 'OK1']);

    expect(Payment::query()->sole()->status)->toBe(Payment::STATUS_VERIFIED);
});

it('hands collector cash to the office and records a shortage', function () {
    $owner = userWithRole('ISP Owner');
    $this->actingAs($this->collector)->post(route('collector.collect', $this->subscriber), ['amount' => 600, 'method' => 'cash']);
    $other = activeBilledSubscriber($this->zone, 'karim');
    $this->actingAs($this->collector)->post(route('collector.collect', $other), ['amount' => 400, 'method' => 'cash']);

    $this->actingAs($this->collector)->get(route('collector.collections'))->assertOk()->assertSee('১,০০০');
    $this->actingAs($this->collector)->post(route('collector.submit'), ['note' => 'Evening'])->assertRedirect(route('collector.collections'));

    $submission = CollectorSubmission::query()->sole();
    expect((float) $submission->amount)->toBe(1000.0)->and($submission->payments_count)->toBe(2)
        ->and(Payment::query()->whereNull('submission_id')->count())->toBe(0);

    $this->actingAs($this->collector)->post(route('collector.submit'))->assertSessionHas('error');

    $this->actingAs($owner)->get(route('submissions.index'))->assertOk();
    $this->actingAs($owner)->post(route('submissions.receive', $submission), ['received_amount' => 950])->assertSessionHasErrors('receive_note');
    $this->actingAs($owner)->post(route('submissions.receive', $submission), ['received_amount' => '৯৫০', 'receive_note' => '50 short, will pay tomorrow'])
        ->assertRedirect(route('submissions.show', $submission));

    expect($submission->refresh()->status)->toBe(CollectorSubmission::STATUS_RECEIVED)->and($submission->difference())->toBe(-50.0);
    $this->actingAs($owner)->get(route('submissions.show', $submission))->assertOk()->assertSee('50 short');

    // Received cash can no longer be cancelled.
    $this->actingAs($owner)->post(route('payments.void', Payment::query()->first()), ['reason' => 'x'])->assertSessionHas('error');
});

it('shows receipts only to staff with access', function () {
    $this->actingAs($this->officer)->post(route('payments.store', $this->subscriber), ['amount' => 600, 'method' => 'cash']);
    $payment = Payment::query()->sole();
    $otherCollector = userWithRole('Collector');

    $this->actingAs($this->officer)->get(route('payments.receipt', $payment))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($otherCollector)->get(route('payments.receipt', $payment))->assertForbidden();
    $this->actingAs($otherCollector)->get(route('collector.payment', $payment))->assertNotFound();
});

it('serves the collector PWA manifest, service worker and offline page', function () {
    $this->get(route('collector.manifest'))->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->assertJsonPath('display', 'standalone');
    $this->get(route('collector.sw'))->assertOk()->assertHeader('Service-Worker-Allowed', '/collector/');
    $this->get(route('collector.offline'))->assertOk();
    $this->get(route('collector.home'))->assertRedirect(route('login'));
});

it('limits a user to their work areas from the user form', function () {
    $owner = userWithRole('ISP Owner');

    $this->actingAs($owner)->put(route('users.update', $this->collector), [
        'name' => $this->collector->name, 'email' => $this->collector->email, 'roles' => ['Collector'], 'status' => 'active',
        'zones' => [$this->otherZone->id],
    ])->assertSessionHasNoErrors();

    expect($this->collector->zones()->pluck('zones.id')->all())->toBe([$this->otherZone->id]);
});
