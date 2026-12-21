<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Router;
use App\Modules\Reports\Services\DashboardMetrics;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('separates monthly billing and verified collections and respects the selected zone', function () {
    $owner = userWithRole('Manager', ['locale' => 'en']);
    $customer = Subscriber::factory()->active()->create();
    $other = Subscriber::factory()->active()->create();
    Invoice::factory()->create(['subscriber_id' => $customer->id, 'total' => 425, 'due' => 225]);
    Invoice::factory()->create(['subscriber_id' => $customer->id, 'total' => 1000, 'status' => 'void', 'due' => 0]);
    Payment::factory()->create(['subscriber_id' => $customer->id, 'amount' => 200, 'status' => 'verified']);
    Payment::factory()->create(['subscriber_id' => $customer->id, 'amount' => 999, 'status' => 'pending']);
    Payment::factory()->create(['subscriber_id' => $other->id, 'amount' => 5000, 'status' => 'verified']);
    $this->actingAs($owner)->withSession(['zone_id' => $customer->zone_id])->get(route('dashboard.metrics'))->assertOk()
        ->assertSee(bdt(425))->assertSee(bdt(200))->assertSee(bdt(225))->assertDontSee(bdt(5000));
    $this->actingAs(userWithRole('Support Agent'))->get(route('dashboard.metrics'))->assertOk()->assertDontSee('data-billing-chart', false);
});

it('authorizes every report and its exports according to module and underlying permission', function () {
    $this->get(route('reports.index'))->assertRedirect();
    $this->actingAs(userWithRole('Collector'))->get(route('reports.index'))->assertForbidden();
    $billing = userWithRole('Billing Officer');
    $this->actingAs($billing)->get(route('reports.index'))->assertOk()->assertSee(route('reports.show', 'aging'))->assertDontSee(route('reports.show', 'inventory'));
    $this->get(route('reports.show', ['report' => 'inventory', 'export' => 'xlsx']))->assertForbidden();
    $this->get(route('reports.show', 'unknown'))->assertNotFound();
    $reseller = userWithRole('Reseller', ['reseller_id' => Reseller::factory()->create()->id]);
    $reseller->givePermissionTo(['reports.view', 'billing.view', 'dashboard.view']);
    $this->actingAs($reseller)->get(route('reports.show', 'billing'))->assertForbidden();
    $this->get(route('dashboard.metrics'))->assertForbidden();
    $this->actingAs(userWithRole('Manager'));
    app(SettingsService::class)->set(['modules.disabled' => ['inventory']]);
    $this->get(route('reports.show', 'inventory'))->assertNotFound();
    app(SettingsService::class)->set(['modules.disabled' => ['reports']]);
    $this->get(route('reports.index'))->assertNotFound();
});

it('filters due age at bucket boundaries and counts only verified field collections', function () {
    $this->actingAs(userWithRole('Manager', ['locale' => 'en']));
    $collector = userWithRole('Collector');
    $s = Subscriber::factory()->active()->create();
    foreach ([0, 1, 30, 31, 60, 61] as $days) {
        Invoice::factory()->create(['subscriber_id' => $s->id, 'due_date' => today()->subDays($days)]);
    }
    foreach (['current' => 1, '30' => 2, '60' => 2, 'older' => 1] as $band => $expected) {
        $this->getJson(route('reports.show', ['report' => 'aging', 'filters' => ['age' => $band]]))->assertOk()->assertJsonPath('recordsFiltered', $expected);
    }
    $base = ['collected_by' => $collector->id, 'subscriber_id' => $s->id, 'source' => 'collector', 'amount' => 125];
    Payment::factory()->create($base);
    Payment::factory()->create($base + ['status' => 'pending']);
    Payment::factory()->create(array_replace($base, ['source' => 'counter']));
    $this->getJson(route('reports.show', 'collectors'))->assertOk()->assertJsonPath('data.0.collected', bdt(125))->assertJsonPath('data.0.receipts', '1');
    $this->getJson(route('reports.show', 'active'))->assertOk()->assertJsonPath('recordsFiltered', 1);
    $this->getJson(route('reports.show', 'expired'))->assertOk()->assertJsonPath('recordsFiltered', 0);
});

it('renders and exports the registered report', function (string $report) {
    $this->actingAs(userWithRole('Manager'));
    $this->get(route('reports.show', $report))->assertOk();
    $this->getJson(route('reports.show', $report))->assertOk()->assertJsonStructure(['recordsTotal', 'recordsFiltered', 'data']);
    foreach (['pdf', 'xlsx'] as $format) {
        $this->get(route('reports.show', ['report' => $report, 'export' => $format]))->assertOk()->assertDownload();
    }
})->with(['billing', 'collections', 'aging', 'active', 'expired', 'zone-revenue', 'collectors', 'ticket-sla', 'router-sync', 'inventory']);

it('keeps same-month joins out of the opening cohort and distinguishes missing router samples from zero', function () {
    $owner = userWithRole('ISP Owner', ['locale' => 'en']);
    $this->actingAs($owner);
    $lastMonth = today()->subMonthNoOverflow()->startOfMonth();
    $new = Subscriber::factory()->active()->create(['connection_date' => today()]);
    $old = Subscriber::factory()->active()->create(['connection_date' => $lastMonth]);
    Subscriber::factory()->active()->create(['connection_date' => $lastMonth]);
    foreach ([$new, $old] as $subscriber) {
        $subscriber->forceFill(['status' => 'terminated'])->saveQuietly();
        DB::table('subscriber_status_logs')->insert([
            'subscriber_id' => $subscriber->id, 'from_status' => 'active', 'to_status' => 'terminated', 'created_at' => now(),
        ]);
    }
    $metrics = fn () => collect(app(DashboardMetrics::class)->forUser($owner)['stats'])->keyBy(fn (array $stat) => $stat[0]);
    $stats = $metrics();
    expect($stats['Monthly churn'][1])->toBe(num(50, 1).'%')
        ->and($stats['Terminations this month'][1])->toBe(num(2))
        ->and($stats['Online sessions'][1])->toBe('—');
    $router = Router::factory()->create(['is_active' => true]);
    Cache::put('router:sessions:'.$router->id, 0, 420);
    expect($metrics()['Online sessions'][1])->toBe(num(0));
});
