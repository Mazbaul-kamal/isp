<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Portal\Notifications\PortalRequestReceived;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Notifications\CustomerReplied;
use Database\Seeders\TicketCategorySeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true, 'portal.bkash_number' => '01700000099']);
    Carbon::setTestNow('2026-12-10 10:00');
    $this->zone = Zone::factory()->create();
    $this->package = Package::factory()->create(['name' => 'Home 20', 'price' => 800, 'show_in_portal' => true, 'connection_type' => 'pppoe']);
    $this->bigger = Package::factory()->create(['name' => 'Home 40', 'price' => 1200, 'show_in_portal' => true, 'connection_type' => 'pppoe']);
    $this->subscriber = Subscriber::factory()->create([
        'zone_id' => $this->zone->id, 'router_id' => Router::factory()->create()->id, 'package_id' => $this->package->id,
        'connection_type' => 'pppoe', 'phone' => '01711000111', 'pppoe_username' => 'rahim', 'status' => Subscriber::STATUS_ACTIVE,
        'expires_at' => '2026-12-25',
    ]);
});

/**
 * Ask for a code and return it from the queued SMS.
 */
function portalCode(string $login): string
{
    Queue::fake();
    test()->post(route('portal.login.send'), ['login' => $login])->assertRedirect(route('portal.verify'));
    $code = null;
    Queue::assertPushed(SendSmsJob::class, function (SendSmsJob $job) use (&$code): bool {
        preg_match('/\d{6}/', $job->message, $m);
        $code = $m[0] ?? null;

        return $job->purpose === 'portal.otp' && $job->to === '01711000111';
    });

    return (string) $code;
}

function portalLogin(string $login = '01711000111'): void
{
    $code = portalCode($login);
    test()->post(route('portal.verify.check'), ['code' => $code])->assertRedirect(route('portal.home'));
}

it('signs a customer in with an SMS code by phone, ID or PPPoE name', function () {
    $this->get(route('portal.home'))->assertRedirect(route('portal.login'));
    $this->get(route('portal.login'))->assertOk();

    $code = portalCode('rahim');
    $this->post(route('portal.verify.check'), ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post(route('portal.verify.check'), ['code' => $code])->assertRedirect(route('portal.home'));

    expect(Auth::guard('subscriber')->id())->toBe($this->subscriber->id)
        ->and($this->subscriber->refresh()->portal_login_at)->not->toBeNull();

    $this->get(route('portal.home'))->assertOk()->assertSee('Home 20')->assertSee($this->subscriber->code);
    $this->get(route('portal.account'))->assertOk()->assertSee('rahim');

    // The code is single-use.
    $this->post(route('portal.logout'))->assertRedirect(route('portal.login'));
    $this->withSession(['portal.login' => 'rahim'])->post(route('portal.verify.check'), ['code' => $code])->assertSessionHasErrors('code');
});

it('does not reveal unknown numbers and limits code requests', function () {
    Queue::fake();
    $this->post(route('portal.login.send'), ['login' => '01999999999'])->assertRedirect(route('portal.verify'));
    Queue::assertNothingPushed();
    $this->post(route('portal.login.send'), ['login' => '01999999999'])->assertSessionHasErrors('login');

    $this->post(route('portal.login.send'), ['login' => '01711000111'])->assertRedirect(route('portal.verify'));
    $this->post(route('portal.login.send'), ['login' => '01711000111'])->assertSessionHasErrors('login');
    Queue::assertPushed(SendSmsJob::class, 1);

    // Five wrong codes lock that code.
    RateLimiter::clear('portal-otp-min:01711000111');
    $this->travel(2)->minutes();
    $code = portalCode('01711000111');
    foreach (range(1, 5) as $i) {
        $this->post(route('portal.verify.check'), ['code' => '111111']);
    }
    $this->post(route('portal.verify.check'), ['code' => $code])->assertSessionHasErrors('code');
});

it('lets a number with two connections choose one, and refuses terminated lines', function () {
    $second = Subscriber::factory()->create(['zone_id' => $this->zone->id, 'package_id' => $this->package->id, 'phone' => '01711000111', 'status' => Subscriber::STATUS_EXPIRED]);
    $other = Subscriber::factory()->create(['zone_id' => $this->zone->id, 'package_id' => $this->package->id, 'phone' => '01811000222']);

    $code = portalCode('01711000111');
    $this->post(route('portal.verify.check'), ['code' => $code])->assertRedirect(route('portal.accounts'));
    $this->get(route('portal.accounts'))->assertOk()->assertSee($second->code);
    $this->post(route('portal.accounts.choose', $other))->assertNotFound();
    $this->post(route('portal.accounts.choose', $second))->assertRedirect(route('portal.home'));
    expect(Auth::guard('subscriber')->id())->toBe($second->id);

    $second->forceFill(['status' => Subscriber::STATUS_TERMINATED])->save();
    Auth::forgetGuards();
    $this->get(route('portal.home'))->assertRedirect(route('portal.login'));
});

it('shows only my bills and takes a bKash payment for the office to verify', function () {
    Notification::fake();
    $billing = app(BillingService::class);
    $invoice = $billing->generate($this->subscriber, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-10'));
    $stranger = Subscriber::factory()->create(['zone_id' => $this->zone->id, 'package_id' => $this->package->id, 'status' => Subscriber::STATUS_ACTIVE, 'expires_at' => '2026-12-25']);
    $theirs = $billing->generate($stranger, Carbon::parse('2026-12-10'), Carbon::parse('2026-12-10'));
    $verifier = userWithRole('Billing Officer');
    $staff = userWithRole('Manager');

    // A staff login in the same browser must not verify the customer's own submission.
    $this->actingAs($staff);
    portalLogin();

    $this->get(route('portal.invoices'))->assertOk()->assertSee($invoice->number)->assertDontSee($theirs->number);
    $this->get(route('portal.invoices.show', $invoice))->assertOk();
    $this->get(route('portal.invoices.show', $theirs))->assertNotFound();
    $this->get(route('portal.invoices.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('portal.pay'))->assertOk()->assertSee('01700000099');

    $this->post(route('portal.pay.store'), ['method' => 'nagad', 'amount' => '800', 'trx_id' => 'ABC123XYZ', 'sender_number' => '01711000111'])->assertSessionHasErrors('method');
    $this->post(route('portal.pay.store'), ['method' => 'bkash', 'amount' => '৮০০', 'trx_id' => 'abc 123 xyz', 'sender_number' => '01711000111'])->assertRedirect(route('portal.payments'));

    $payment = Payment::query()->sole();
    expect($payment->status)->toBe(Payment::STATUS_PENDING)
        ->and($payment->source)->toBe('portal')
        ->and($payment->trx_id)->toBe('ABC123XYZ')
        ->and($payment->collected_by)->toBeNull()
        ->and($invoice->refresh()->status)->toBe(Invoice::STATUS_UNPAID);

    Notification::assertSentTo($verifier, PortalRequestReceived::class);
    $this->post(route('portal.pay.store'), ['method' => 'bkash', 'amount' => '800', 'trx_id' => 'ABC123XYZ', 'sender_number' => '01711000111'])->assertSessionHasErrors('trx_id');
    $this->get(route('portal.payments'))->assertOk()->assertSee('ABC123XYZ');
    $this->get(route('portal.home'))->assertOk()->assertSee('ABC123XYZ');
});

it('opens a complaint from the portal and hides staff-only notes', function () {
    Queue::fake();
    Notification::fake();
    (new TicketCategorySeeder)->run();
    $tech = userWithRole('Technician');
    portalLogin();

    $this->get(route('portal.tickets.create'))->assertOk();
    $this->post(route('portal.tickets.store'), ['category_id' => TicketCategory::query()->value('id'), 'subject' => 'No internet'])->assertRedirect();

    $ticket = Ticket::query()->sole();
    expect($ticket->channel)->toBe('portal')->and($ticket->subscriber_id)->toBe($this->subscriber->id)->and($ticket->created_by)->toBeNull();

    $ticket->forceFill(['assigned_to' => $tech->id, 'status' => Ticket::STATUS_ASSIGNED])->save();
    $ticket->updates()->create(['type' => 'note', 'note' => 'Internal: customer owes money']);

    $this->post(route('portal.tickets.reply', $ticket), ['note' => 'Still down'])->assertRedirect();
    Notification::assertSentTo($tech, CustomerReplied::class);

    $this->get(route('portal.tickets.show', $ticket))->assertOk()->assertSee('Still down')->assertDontSee('Internal: customer owes money');
    $this->get(route('portal.tickets.index'))->assertOk()->assertSee($ticket->number);

    $foreign = Ticket::factory()->create(['subscriber_id' => Subscriber::factory()->create(['zone_id' => $this->zone->id, 'package_id' => $this->package->id])->id]);
    $this->get(route('portal.tickets.show', $foreign))->assertNotFound();

    $this->actingAs(userWithRole('Support Agent'))->get(route('tickets.show', $ticket))->assertOk()->assertSee('Still down');
});

it('requests a package change that the office approves', function () {
    Queue::fake();
    Notification::fake();
    $manager = userWithRole('Manager');
    portalLogin();

    $this->get(route('portal.packages'))->assertOk()->assertSee('Home 40');
    $this->post(route('portal.packages.store'), ['package_id' => $this->package->id])->assertSessionHas('error');
    $this->post(route('portal.packages.store'), ['package_id' => $this->bigger->id, 'note' => 'Need speed'])->assertRedirect(route('portal.packages'));
    $this->post(route('portal.packages.store'), ['package_id' => $this->bigger->id])->assertSessionHas('error');

    $request = PackageRequest::query()->sole();
    Notification::assertSentTo($manager, PortalRequestReceived::class);

    $this->actingAs($manager)->get(route('package-requests.index'))->assertOk();
    $this->actingAs($manager)->getJson(route('package-requests.index', ['draw' => 1, 'filters' => ['status' => 'pending']]))->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->actingAs($manager)->post(route('package-requests.approve', $request))->assertRedirect();

    expect($request->refresh()->status)->toBe(PackageRequest::STATUS_APPROVED)
        ->and($request->handled_by)->toBe($manager->id)
        ->and($this->subscriber->refresh()->package_id)->toBe($this->bigger->id);
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'portal.package_approved');

    $this->actingAs($manager)->post(route('package-requests.approve', $request))->assertSessionHas('error');
    $this->actingAs(userWithRole('Collector'))->get(route('package-requests.index'))->assertForbidden();
});

it('hides the portal when the module is off', function () {
    app(SettingsService::class)->set(['modules.disabled' => ['portal']]);
    $this->get(route('portal.login'))->assertNotFound();
});

it('saves the portal settings', function () {
    $admin = userWithRole();
    $this->actingAs($admin)->get(route('settings.edit', 'portal'))->assertOk();
    $this->actingAs($admin)->put(route('settings.update', 'portal'), [
        'bkash_number' => '০১৮১১০০০২২২', 'nagad_number' => '', 'rocket_number' => '', 'payment_note' => 'Send Money', 'package_requests' => '1',
        'otp_template' => 'No code here', 'sms_package_approved_template' => 'ok', 'sms_package_rejected_template' => 'no',
    ])->assertSessionHasErrors('otp_template');
    $this->actingAs($admin)->put(route('settings.update', 'portal'), [
        'bkash_number' => '০১৮১১০০০২২২', 'nagad_number' => '', 'rocket_number' => '', 'payment_note' => 'Send Money', 'package_requests' => '1',
        'otp_template' => 'Code {code}', 'sms_package_approved_template' => 'ok', 'sms_package_rejected_template' => 'no',
    ])->assertRedirect();

    expect(setting('portal.bkash_number'))->toBe('01811000222');
});

it('signs into the customer API and records a retried wallet payment only once', function () {
    seedRoles();
    Notification::fake();
    Queue::fake();
    $this->postJson('/api/v1/customer/otp', ['login' => $this->subscriber->code])->assertOk();
    $sms = Queue::pushed(SendSmsJob::class)->sole();
    expect(preg_match('/[0-9]{6}/', $sms->message, $matches))->toBe(1);
    $token = $this->postJson('/api/v1/customer/login', ['login' => $this->subscriber->code, 'code' => $matches[0]])
        ->assertOk()->json('token');
    $this->withToken($token)->getJson('/api/v1/customer/home')->assertOk()->assertJsonPath('id', $this->subscriber->id);
    $this->withHeader('Idempotency-Key', (string) Str::uuid());
    $data = ['method' => 'bkash', 'amount' => '300', 'trx_id' => 'TESTWALLET01', 'sender_number' => $this->subscriber->phone];
    $first = $this->postJson('/api/v1/customer/payments', $data)->assertCreated();
    $this->postJson('/api/v1/customer/payments', $data)->assertCreated()->assertExactJson($first->json());
    expect(Payment::where('trx_id', 'TESTWALLET01')->count())->toBe(1);
    $this->deleteJson('/api/v1/customer/session')->assertOk();
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
