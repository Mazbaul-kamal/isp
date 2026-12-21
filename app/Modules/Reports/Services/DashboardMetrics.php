<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardMetrics
{
    /** @return array<string,mixed> */
    public function forUser(User $user): array
    {
        $data = ['stats' => [], 'groups' => [], 'trend' => null];
        $start = today()->startOfMonth();
        $zone = session('zone_id') ? Zone::find(session('zone_id')) : null;
        $zones = $zone?->descendantIds();
        $scope = fn ($q, string $column) => $q->when($zones !== null, fn ($q) => $q->whereIn($column, $zones));
        $subscribers = $scope(Subscriber::query(), 'subscribers.zone_id');
        $subscriberIds = (clone $subscribers)->withTrashed()->select('subscribers.id');

        if ($user->can('subscribers.view')) {
            $counts = (clone $subscribers)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
            $data['stats'][] = ['Total subscribers', num($counts->sum()), 'people', 'primary'];
            foreach (['active' => ['Active subscribers', 'person-check', 'success'], 'expired' => ['Expired subscribers', 'person-dash', 'warning'], 'suspended' => ['Suspended subscribers', 'pause-circle', 'danger']] as $status => [$label,$icon,$tone]) {
                $data['stats'][] = [$label, num($counts[$status] ?? 0), $icon, $tone];
            }
            $data['stats'][] = ['New connections this month', num((clone $subscribers)->whereBetween('connection_date', [$start, today()->toDateString()])->count()), 'person-plus', 'primary'];
            $churn = DB::table('subscriber_status_logs')->whereIn('subscriber_id', $subscriberIds)->where('to_status', 'terminated')
                ->whereBetween('created_at', [$start, now()])->distinct()->count('subscriber_id');
            $lostIds = DB::table('subscriber_status_logs')->select('subscriber_id')->where('to_status', 'terminated')->whereBetween('created_at', [$start, now()]);
            $openingBase = (clone $subscribers)->where('connection_date', '<', $start->toDateString())
                ->where(fn ($q) => $q->where('status', '!=', 'terminated')->orWhereIn('id', $lostIds));
            $openingCount = (clone $openingBase)->count();
            $lost = $openingBase->whereIn('id', $lostIds)->count();
            $data['stats'][] = ['Monthly churn', $openingCount ? num(100 * $lost / $openingCount, 1).'%' : '—', 'graph-down', 'secondary', __('Terminated share of opening subscribers')];
            $data['stats'][] = ['Terminations this month', num($churn), 'person-x', 'secondary'];
            $packageName = app()->getLocale() === 'bn' ? "COALESCE(NULLIF(packages.name_bn,''),packages.name)" : 'packages.name';
            $data['groups']['Package distribution'] = (clone $subscribers)->where('subscribers.status', '!=', 'terminated')->join('packages', 'packages.id', '=', 'subscribers.package_id')
                ->selectRaw("$packageName AS label, COUNT(*) AS amount")->groupBy('packages.id', 'packages.name', 'packages.name_bn')->orderByDesc('amount')->toBase()->get()->all();
        }

        $months = collect(range(5, 0))->map(fn (int $i) => $start->copy()->subMonths($i));
        $trend = ['labels' => $months->map(fn (Carbon $date) => $date->locale(app()->getLocale())->translatedFormat('M Y'))->all(), 'series' => []];
        $from = $months->first();
        if ($user->can('billing.view')) {
            $invoices = Invoice::query()->when($zones !== null, fn ($query) => $query->whereIn('subscriber_id', $subscriberIds))->where('status', '!=', 'void');
            $billed = (clone $invoices)->whereBetween('billing_month', [$from, today()->toDateString()])->selectRaw('SUBSTR(billing_month,1,7) AS period, SUM(total) AS amount')->groupBy('period')->pluck('amount', 'period');
            $data['stats'][] = ['Billed this month', bdt($billed[$start->format('Y-m')] ?? 0), 'receipt', 'primary'];
            $data['stats'][] = ['Outstanding dues', bdt($invoices->sum('due')), 'wallet2', 'warning'];
            $trend['series'][] = ['name' => __('Billed'), 'data' => $months->map(fn ($m) => (float) ($billed[$m->format('Y-m')] ?? 0))->all()];
        }
        if ($user->can('payments.view')) {
            $payments = Payment::query()->when($zones !== null, fn ($query) => $query->whereIn('subscriber_id', $subscriberIds))->where('payments.status', 'verified');
            $received = (clone $payments)->whereBetween('collected_at', [$from, now()])->selectRaw('SUBSTR(collected_at,1,7) AS period, SUM(amount) AS amount')->groupBy('period')->pluck('amount', 'period');
            $data['stats'][] = ['Collected this month', bdt($received[$start->format('Y-m')] ?? 0), 'cash-stack', 'success'];
            $trend['series'][] = ['name' => __('Collected'), 'data' => $months->map(fn ($m) => (float) ($received[$m->format('Y-m')] ?? 0))->all()];
            $payments->whereBetween('collected_at', [$start, now()]);
            $data['groups']['Collection by method'] = (clone $payments)->selectRaw('method AS label, SUM(amount) AS amount')->groupBy('method')->orderByDesc('amount')->toBase()->get()
                ->each(fn ($row) => $row->label = __(Payment::METHODS[$row->label] ?? $row->label))->all();
            $data['groups']['Collection by collector'] = (clone $payments)->where('source', 'collector')->leftJoin('users', 'users.id', '=', 'payments.collected_by')
                ->selectRaw('users.name AS label, SUM(amount) AS amount')->groupBy('users.id', 'users.name')->orderByDesc('amount')->toBase()->get()->all();
            $data['groups']['Collection by zone'] = (clone $payments)->join('subscribers', 'subscribers.id', '=', 'payments.subscriber_id')
                ->leftJoin('zones', 'zones.id', '=', 'subscribers.zone_id')->selectRaw("COALESCE(NULLIF(zones.name_bn,''),zones.name) AS label_bn, zones.name AS label, SUM(amount) AS amount")
                ->groupBy('zones.id', 'zones.name', 'zones.name_bn')->orderByDesc('amount')->toBase()->get()
                ->each(fn ($row) => $row->label = app()->getLocale() === 'bn' ? $row->label_bn : $row->label)->all();
        }
        if ($trend['series']) {
            $data['trend'] = $trend;
        }
        if ($user->can('tickets.view') && app(ModuleRegistry::class)->isEnabled('support')) {
            $data['stats'][] = ['Open tickets', num($scope(Ticket::query(), 'zone_id')->whereIn('status', Ticket::ACTIVE_STATUSES)->count()), 'headset', 'accent'];
        }
        if ($user->can('routers.view')) {
            $keys = $scope(Router::query(), 'zone_id')->where('is_active', true)->pluck('id')->map(fn ($id) => 'router:sessions:'.$id)->all();
            $samples = array_filter(Cache::many($keys), fn ($v) => $v !== null);
            $data['stats'][] = ['Online sessions', $samples ? num(array_sum($samples)) : '—', 'broadcast', 'success',
                __('Fresh router samples: :seen/:total', ['seen' => num(count($samples)), 'total' => num(count($keys))])];
        }

        return $data;
    }
}
