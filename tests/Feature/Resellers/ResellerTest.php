<?php

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Support\Carbon;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true, 'billing.grace_days' => 3]);
    Carbon::setTestNow('2026-12-10 10:00');
    $this->zone = Zone::factory()->create();
    $this->router = Router::factory()->create();
    $this->package = Package::factory()->create(['price' => 600, 'validity_days' => 30, 'router_profile' => '10Mbps']);
    $this->owner = userWithRole('ISP Owner');
    $this->reseller = Reseller::factory()->create(['commission_rate' => 20, 'auto_renew' => true]);
    $this->login = userWithRole('Reseller');
    $this->login->forceFill(['reseller_id' => $this->reseller->id])->save();
});

function resellerSubscriber(?Reseller $reseller, string $username, bool $activate = true): Subscriber
{
    $subscriber = Subscriber::factory()->create([
        'zone_id' => test()->zone->id,
        'router_id' => test()->router->id,
        'package_id' => test()->package->id,
        'pppoe_username' => $username,
        'status' => Subscriber::STATUS_PENDING,
        'connection_date' => null,
        'billing_day' => null,
        'expires_at' => null,
        'monthly_discount' => 0,
        'reseller_id' => $reseller?->id,
    ]);

    if ($activate) {
        app(SubscriberService::class)->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
    }

    return $subscriber->refresh();
}

function rechargeReseller(Reseller $reseller, float $amount): void
{
    test()->actingAs(test()->owner)->post(route('resellers.recharge', $reseller), ['amount' => $amount, 'method' => 'cash'])->assertSessionHas('success');
    $reseller->refresh();
}

it('adds a reseller with a panel login', function () {
    $this->actingAs($this->owner)->post(route('resellers.store'), [
        'name' => 'Rahim Uddin', 'company' => 'Rahim Net', 'phone' => '01712345678', 'commission_rate' => '15', 'status' => 'active', 'auto_renew' => '1',
        'login_email' => 'rahim@example.com', 'login_phone' => '01812345678', 'login_password' => 'secret123', 'login_password_confirmation' => 'secret123',
    ])->assertRedirect();

    $reseller = Reseller::query()->where('company', 'Rahim Net')->sole();
    $user = User::query()->where('email', 'rahim@example.com')->sole();

    expect($reseller->code)->toBe('RS'.str_pad((string) $reseller->id, 6, '0', STR_PAD_LEFT))
        ->and($user->reseller_id)->toBe($reseller->id)
        ->and($user->hasRole('Reseller'))->toBeTrue();

    $this->actingAs($this->owner)->get(route('resellers.index'))->assertOk()->assertSee(__('Resellers'));
    $this->actingAs($this->owner)->getJson(route('resellers.index', ['draw' => 1]))->assertOk()->assertJsonPath('recordsTotal', 2);
    $this->actingAs($this->owner)->get(route('resellers.show', $reseller))->assertOk()->assertSee('Rahim Net')->assertSee('rahim@example.com');
    $this->actingAs($this->owner)->get(route('resellers.edit', $reseller))->assertOk();
});

it('recharges and adjusts the balance with a statement line for each', function () {
    rechargeReseller($this->reseller, 1000);

    $this->actingAs($this->owner)->post(route('resellers.recharge', $this->reseller), ['amount' => 500, 'method' => 'bkash'])
        ->assertSessionHasErrors('reference');
    $this->actingAs($this->owner)->post(route('resellers.adjust', $this->reseller), ['direction' => 'deduct', 'amount' => 150, 'note' => 'Router cost'])
        ->assertSessionHas('success');

    expect((float) $this->reseller->refresh()->balance)->toBe(850.0)
        ->and(ResellerTransaction::query()->orderBy('id')->pluck('type')->all())->toBe(['recharge', 'adjustment'])
        ->and((float) ResellerTransaction::query()->latest('id')->value('balance_after'))->toBe(850.0);

    $this->actingAs($this->owner)->getJson(route('resellers.show', [$this->reseller, 'draw' => 1]))->assertOk()->assertJsonPath('recordsTotal', 2);
    $this->actingAs($this->owner)->get(route('resellers.statement.pdf', $this->reseller))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $collector = userWithRole('Collector');
    $this->actingAs($collector)->post(route('resellers.recharge', $this->reseller), ['amount' => 100, 'method' => 'cash'])->assertForbidden();
});

it('renews a subscriber at the wholesale price and clears the bill', function () {
    $subscriber = resellerSubscriber($this->reseller, 'rs-one');
    $invoice = $subscriber->invoices()->sole();
    expect($invoice->status)->toBe(Invoice::STATUS_UNPAID);

    rechargeReseller($this->reseller, 1000);

    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('success');

    $payment = Payment::query()->sole();
    $line = ResellerTransaction::query()->where('type', 'renewal')->sole();

    expect($invoice->refresh()->status)->toBe(Invoice::STATUS_PAID)
        ->and($payment->method)->toBe('reseller')
        ->and($payment->source)->toBe('reseller')
        ->and($payment->status)->toBe(Payment::STATUS_VERIFIED)
        ->and((float) $line->amount)->toBe(-480.0)
        ->and((float) $line->commission)->toBe(120.0)
        ->and((float) $this->reseller->refresh()->balance)->toBe(520.0);

    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('error');
});

it('uses the reseller own wholesale price and refuses when the balance is short', function () {
    $this->actingAs($this->owner)->put(route('resellers.prices.update', $this->reseller), [
        'prices' => [$this->package->id => ['wholesale_price' => '550', 'retail_price' => '700']],
    ])->assertRedirect(route('resellers.show', $this->reseller));

    $subscriber = resellerSubscriber($this->reseller, 'rs-two');
    rechargeReseller($this->reseller, 500);

    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('error');
    expect(Payment::query()->count())->toBe(0);

    $this->reseller->update(['credit_limit' => 100]);
    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('success');

    expect((float) $this->reseller->refresh()->balance)->toBe(-50.0)
        ->and((float) ResellerTransaction::query()->where('type', 'renewal')->value('commission'))->toBe(50.0);

    $this->actingAs($this->login)->get(route('reseller.prices'))->assertOk()->assertSee($this->package->name);
});

it('pays new bills automatically when the balance allows', function () {
    rechargeReseller($this->reseller, 1000);

    $paid = resellerSubscriber($this->reseller, 'rs-auto');
    expect($paid->invoices()->sole()->status)->toBe(Invoice::STATUS_PAID)
        ->and((float) $this->reseller->refresh()->balance)->toBe(520.0);

    $manual = Reseller::factory()->withBalance(1000)->create(['auto_renew' => false]);
    $waiting = resellerSubscriber($manual, 'rs-manual');
    expect($waiting->invoices()->sole()->status)->toBe(Invoice::STATUS_UNPAID)
        ->and((float) $manual->refresh()->balance)->toBe(1000.0);

    Carbon::setTestNow('2027-01-10 01:00');
    app(BillingService::class)->run();

    expect($paid->invoices()->count())->toBe(2)
        ->and($paid->invoices()->open()->count())->toBe(0)
        ->and((float) $this->reseller->refresh()->balance)->toBe(40.0);
});

it('credits commission on direct payments and undoes reseller money when a payment is cancelled', function () {
    $subscriber = resellerSubscriber($this->reseller, 'rs-direct');

    $cash = app(PaymentService::class)->receive($subscriber, ['amount' => 600, 'method' => 'cash'], 'counter', $this->owner);
    expect((float) $this->reseller->refresh()->balance)->toBe(120.0)
        ->and(ResellerTransaction::query()->where('type', 'commission')->sole()->payment_id)->toBe($cash->id);

    $this->actingAs($this->owner)->post(route('payments.void', $cash), ['reason' => 'Wrong entry'])->assertSessionHas('success');
    expect((float) $this->reseller->refresh()->balance)->toBe(0.0)
        ->and(ResellerTransaction::query()->where('type', 'reversal')->count())->toBe(1);

    rechargeReseller($this->reseller, 480);
    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('success');
    expect((float) $this->reseller->refresh()->balance)->toBe(0.0);

    $renewal = Payment::query()->where('method', 'reseller')->sole();
    $this->actingAs($this->owner)->post(route('payments.void', $renewal), ['reason' => 'Duplicate'])->assertSessionHas('success');

    expect((float) $this->reseller->refresh()->balance)->toBe(480.0)
        ->and(ResellerTransaction::query()->where('type', 'refund')->count())->toBe(1)
        ->and($subscriber->invoices()->sole()->status)->toBe(Invoice::STATUS_UNPAID);
});

it('turns an expired line back on when the reseller renews it', function () {
    $subscriber = resellerSubscriber($this->reseller, 'rs-expired');

    Carbon::setTestNow('2026-12-15 01:00');
    app(BillingService::class)->run();
    expect($subscriber->refresh()->status)->toBe(Subscriber::STATUS_EXPIRED);

    rechargeReseller($this->reseller, 480);
    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $subscriber))->assertSessionHas('success');

    expect($subscriber->refresh()->status)->toBe(Subscriber::STATUS_ACTIVE);
});

it('keeps the reseller panel limited to its own subscribers', function () {
    $own = resellerSubscriber($this->reseller, 'rs-own');
    $other = resellerSubscriber(Reseller::factory()->create(), 'rs-other');
    $office = resellerSubscriber(null, 'office-line');

    $this->actingAs($this->login)->get(route('dashboard'))->assertRedirect(route('reseller.home'));
    $this->actingAs($this->login)->get(route('reseller.home'))->assertOk()->assertSee(__('My Subscribers'))->assertDontSee(__('Billing Runs'));
    $this->actingAs($this->login)->getJson(route('reseller.subscribers.index', ['draw' => 1]))->assertOk()
        ->assertJsonPath('recordsTotal', 1)->assertSee($own->code)->assertDontSee($other->code);
    $this->actingAs($this->login)->get(route('reseller.subscribers.show', $own))->assertOk()->assertSee($own->name);
    $this->actingAs($this->login)->get(route('reseller.subscribers.show', $other))->assertNotFound();
    $this->actingAs($this->login)->get(route('reseller.subscribers.renew.form', $office))->assertNotFound();
    $this->actingAs($this->login)->post(route('reseller.subscribers.renew', $other))->assertNotFound();
    $this->actingAs($this->login)->get(route('subscribers.index'))->assertForbidden();
    $this->actingAs($this->login)->get(route('resellers.index'))->assertForbidden();
    $this->actingAs($this->login)->get(route('reseller.statement'))->assertOk();
    $this->actingAs($this->login)->get(route('reseller.statement.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($this->owner)->get(route('reseller.home'))->assertForbidden();

    $this->reseller->update(['status' => Reseller::STATUS_SUSPENDED]);
    $this->actingAs($this->login)->get(route('reseller.home'))->assertForbidden();
});

it('lets a reseller add and activate its own subscriber', function () {
    $this->actingAs($this->login)->get(route('reseller.subscribers.create'))->assertOk()->assertDontSee('monthly_discount');

    $this->actingAs($this->login)->post(route('reseller.subscribers.store'), [
        'name' => 'Karim Mia', 'phone' => '01911222333', 'address' => 'Sherpur Road', 'zone_id' => $this->zone->id,
        'package_id' => $this->package->id, 'router_id' => $this->router->id, 'pppoe_username' => 'karim-rs',
        'monthly_discount' => 500, 'reseller_id' => 999,
    ])->assertRedirect();

    $subscriber = Subscriber::query()->where('pppoe_username', 'karim-rs')->sole();
    expect($subscriber->reseller_id)->toBe($this->reseller->id)
        ->and((float) $subscriber->monthly_discount)->toBe(0.0)
        ->and($subscriber->status)->toBe(Subscriber::STATUS_PENDING);

    rechargeReseller($this->reseller, 1000);
    $this->actingAs($this->login)->post(route('reseller.subscribers.activate', $subscriber))->assertSessionHas('success');

    expect($subscriber->refresh()->status)->toBe(Subscriber::STATUS_ACTIVE)
        ->and($subscriber->invoices()->sole()->status)->toBe(Invoice::STATUS_PAID)
        ->and((float) $this->reseller->refresh()->balance)->toBe(520.0);

    $this->actingAs($this->login)->get(route('reseller.subscribers.edit', $subscriber))->assertOk();
});

it('filters office subscribers by reseller and assigns a reseller from the form', function () {
    $own = resellerSubscriber($this->reseller, 'rs-filter');
    resellerSubscriber(null, 'office-filter');

    $this->actingAs($this->owner)->getJson(route('subscribers.index', ['draw' => 1, 'filters' => ['reseller_id' => $this->reseller->id]]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertSee($own->code);
    $this->actingAs($this->owner)->getJson(route('subscribers.index', ['draw' => 1, 'filters' => ['reseller_id' => 'own']]))
        ->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($this->owner)->get(route('subscribers.create'))->assertOk()->assertSee($this->reseller->company);
    $this->actingAs($this->owner)->get(route('subscribers.show', $own))->assertOk()->assertSee($this->reseller->company);
});
