<?php

use App\Models\User;
use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\AccountTransaction;
use App\Modules\Accounts\Models\Employee;
use App\Modules\Accounts\Models\Payroll;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Services\ResellerService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Models\SubscriberShift;
use Database\Seeders\AccountsSeeder;
use Illuminate\Support\Str;

it('posts signed book movements once and reports only the requested dates and zone', function () {
    $this->actingAs(userWithRole('Manager', ['locale' => 'en']));
    $this->postJson(route('accounts.books.store'), ['name' => 'Branch cash', 'type' => 'cash', 'opening_balance' => '১২৫.২৫'])->assertOk();
    $cash = Account::query()->where('name', 'Branch cash')->sole();
    $bank = Account::query()->where('method', 'bank')->sole();
    $this->get(route('accounts.books.edit', $bank))->assertOk();
    $this->putJson(route('accounts.books.update', $bank), ['opening_balance' => 55, 'method' => 'cash', 'name' => 'Renamed', 'type' => 'wallet'])->assertOk();
    expect($bank->refresh()->name)->toBe('Bank')->and($bank->type)->toBe('bank')->and($bank->method)->toBe('bank');
    $zone = Zone::factory()->create();
    $today = today()->toDateString();
    $base = ['account_id' => $cash->id, 'date' => $today, 'zone_id' => $zone->id, 'reference' => 'Branch <A>'];
    foreach ([['income', 'Installation', '300.17'], ['expense', 'Fiber', '25.55']] as [$type,$category,$amount]) {
        $this->postJson(route('accounts.ledger.store'), $base + compact('type', 'category', 'amount') + ['request_key' => (string) Str::uuid()])->assertOk();
    }
    $transfer = $base + ['type' => 'transfer', 'destination_id' => $bank->id, 'amount' => '১০০.০০', 'request_key' => (string) Str::uuid()];
    $this->postJson(route('accounts.ledger.store'), array_replace($transfer, ['destination_id' => $cash->id]))->assertUnprocessable()->assertJsonValidationErrors('destination_id');
    $this->postJson(route('accounts.ledger.store'), $transfer)->assertOk();
    $this->postJson(route('accounts.ledger.store'), $transfer)->assertOk();
    expect(AccountTransaction::count())->toBe(4);
    $this->assertDatabaseHas('expense_categories', ['name' => 'Fiber']);
    $this->getJson(route('accounts.books', ['q' => 'Branch']))->assertOk()->assertJsonPath('data.0.balance', bdt('299.87'));
    $this->getJson(route('accounts.books', ['q' => 'Bank']))->assertOk()->assertJsonPath('data.0.balance', bdt(155));
    AccountTransaction::factory()->create(['zone_id' => $zone->id, 'date' => today()->subDay(), 'amount' => 900]);
    AccountTransaction::factory()->create(['zone_id' => null, 'date' => $today, 'amount' => 10]);
    $filters = ['date' => $today.' to '.$today, 'zone_id' => $zone->id];
    $this->getJson(route('accounts.profit', compact('filters')))->assertOk()->assertJsonPath('recordsFiltered', 1)
        ->assertJsonPath('data.0.income', bdt('300.17'))->assertJsonPath('data.0.expense', bdt('25.55'))->assertJsonPath('data.0.profit', bdt('274.62'));
    $this->getJson(route('accounts.ledger', ['filters' => ['account_id' => $cash->id, 'date' => $today], 'q' => 'Branch']))->assertOk()
        ->assertJsonPath('recordsFiltered', 3)->assertJsonPath('data.0.reference', 'Branch &lt;A&gt;');
    foreach (['csv', 'xlsx', 'pdf'] as $format) {
        $this->get(route('accounts.profit', ['export' => $format, 'filters' => $filters]))->assertOk()->assertDownload();
    }
});

it('posts actual receipts and reversals once including historical verified collections and reseller deposits', function () {
    $admin = userWithRole('Manager');
    $collector = userWithRole('Collector');
    $subscriber = Subscriber::factory()->create();
    $payments = app(PaymentService::class);
    $pending = $payments->receive($subscriber, ['method' => 'bkash', 'amount' => '421.80'], 'collector', $collector);
    expect(AccountTransaction::count())->toBe(0);
    $payments->verify($pending, $admin);
    $bkash = Account::query()->where('method', 'bkash')->sole();
    $this->assertDatabaseHas('transactions', ['account_id' => $bkash->id, 'amount' => '421.80', 'zone_id' => $subscriber->zone_id, 'source_id' => $pending->id]);
    $zone = $subscriber->zone_id;
    $subscriber->update(['zone_id' => Zone::factory()->create()->id]);
    $payments->void($pending->refresh(), 'Correction');
    $this->assertDatabaseHas('transactions', ['type' => 'income', 'category' => 'Collection reversal', 'amount' => '-421.80', 'zone_id' => $zone]);
    $payments->receive($subscriber, ['method' => 'reseller', 'amount' => 15], 'reseller', $admin);
    app(ResellerService::class)->recharge(Reseller::factory()->create(), '300.25', 'bank', 'R-1');
    $this->assertDatabaseHas('transactions', ['type' => 'income', 'category' => 'Reseller recharge', 'amount' => '300.25', 'reference' => 'R-1']);
    SubscriberShift::query()->create(['subscriber_id' => $subscriber->id, 'from_zone_id' => $zone, 'to_zone_id' => $subscriber->zone_id, 'to_address' => 'North branch']);
    Payment::factory()->create(['method' => 'cash', 'amount' => '580.48', 'subscriber_id' => $subscriber->id, 'collected_at' => now()->subDay()]);
    $this->seed(AccountsSeeder::class);
    $this->seed(AccountsSeeder::class);
    expect(AccountTransaction::count())->toBe(4);
    $this->assertDatabaseHas('transactions', ['category' => 'Subscriber collection', 'amount' => '580.48', 'zone_id' => $zone]);
});

it('snapshots salary and commission and pays the employee only once per month', function () {
    $this->actingAs(userWithRole('Manager', ['locale' => 'en']));
    $this->travelTo(now()->setDate(2026, 11, 29)->startOfDay());
    $collector = userWithRole('Collector');
    $zone = Zone::factory()->create();
    $this->postJson(route('accounts.employees.store'), ['user_id' => $collector->id, 'salary' => 12000, 'join_date' => '2026-10-05', 'commission_rate' => '2.50', 'designation' => 'Collector', 'zone_id' => $zone->id])->assertOk();
    $employee = Employee::query()->sole();
    $this->get(route('accounts.employees.edit', $employee))->assertOk();
    $this->get(route('accounts.payroll.create', $employee))->assertOk()->assertSee($collector->name);
    $subscriber = Subscriber::factory()->create();
    $base = ['subscriber_id' => $subscriber->id, 'collected_by' => $collector->id, 'source' => 'collector', 'collected_at' => '2026-10-19', 'amount' => '1040.40'];
    Payment::factory()->create($base);
    foreach ([['collected_at' => '2026-10-01'], ['collected_at' => '2026-11-01'], ['collected_by' => null], ['source' => 'counter'], ['status' => 'pending'], ['status' => 'void']] as $change) {
        Payment::factory()->create(array_replace($base, $change));
    }
    $pay = ['month' => '2026-10', 'account_id' => Account::query()->where('method', 'bank')->sole()->id, 'deductions' => '১০০'];
    foreach ([['month' => '2026-09'], ['month' => '2027-01'], ['deductions' => 14000]] as $bad) {
        $this->postJson(route('accounts.payroll.store', $employee), array_replace($pay, $bad))->assertUnprocessable();
    }
    expect(Payroll::count())->toBe(0);
    $this->postJson(route('accounts.payroll.store', $employee), $pay)->assertOk();
    $this->postJson(route('accounts.payroll.store', $employee), $pay)->assertUnprocessable()->assertJsonValidationErrors('month');
    expect(Payroll::count())->toBe(1)->and(AccountTransaction::count())->toBe(1);
    $this->assertDatabaseHas('payrolls', ['month' => '2026-10', 'basic' => 12000, 'commission' => '26.01', 'eligible_collections' => '1040.40', 'net' => '11926.01']);
    $this->assertDatabaseHas('transactions', ['account_id' => $pay['account_id'], 'amount' => '-11926.01', 'zone_id' => $zone->id]);
    $this->putJson(route('accounts.employees.update', $employee), ['user_id' => User::factory()->create()->id, 'commission_rate' => 5, 'join_date' => '2026-10-05', 'salary' => 13500, 'designation' => 'Supervisor'])->assertOk();
    expect($employee->refresh()->user_id)->toBe($collector->id)->and(Payroll::query()->sole()->basic)->toBe('12000.00');
    $this->getJson(route('accounts.payroll', ['q' => $collector->name]))->assertOk()->assertJsonPath('data.0.net', bdt('11926.01'));
});

it('protects book and salary pages, writes, exports and disabled module routes', function () {
    $employee = Employee::factory()->create();
    $this->get(route('accounts.books'))->assertRedirect(route('login'));
    $this->actingAs(userWithRole('Collector'));
    $this->get(route('accounts.payroll', ['export' => 'xlsx']))->assertForbidden();
    $this->postJson(route('accounts.payroll.store', $employee), [])->assertForbidden();
    $this->postJson(route('accounts.ledger.store'), [])->assertForbidden();
    $viewer = User::factory()->create()->givePermissionTo('accounts.view');
    $this->actingAs($viewer)->get(route('accounts.ledger'))->assertOk();
    $this->get(route('accounts.ledger.create'))->assertForbidden();
    $this->get(route('accounts.employees'))->assertForbidden();
    $this->actingAs(userWithRole('Manager'));
    foreach (['books', 'books.create', 'ledger', 'ledger.create', 'employees', 'employees.create', 'profit', 'payroll'] as $page) {
        $this->get(route('accounts.'.$page))->assertOk();
    }
    app(SettingsService::class)->set(['modules.disabled' => ['accounts']]);
    $this->get(route('accounts.books'))->assertNotFound();
    $this->get(route('accounts.payroll'))->assertNotFound();
});
