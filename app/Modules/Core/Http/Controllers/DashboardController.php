<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Reports\Services\DashboardMetrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $dashboard): View|RedirectResponse
    {
        // Reseller logins have their own panel.
        if (auth()->user()?->reseller_id && app(ModuleRegistry::class)->isEnabled('resellers')) {
            return redirect()->route('reseller.home');
        }

        // Field staff land in their mobile app instead of the office dashboard.
        if (Gate::denies('dashboard.view') && Gate::allows('payments.collect') && app(ModuleRegistry::class)->isEnabled('collector')) {
            return redirect()->route('collector.home');
        }

        // Technicians land in their app.
        if (Gate::denies('dashboard.view') && Gate::allows('tickets.update') && app(ModuleRegistry::class)->isEnabled('technician') && app(ModuleRegistry::class)->isEnabled('support')) {
            return redirect()->route('technician.home');
        }

        abort_if(request()->user()->reseller_id !== null, 403);
        Gate::authorize('dashboard.view');

        $staff = User::query()->toBase()
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'active' then 1 else 0 end) as active")
            ->selectRaw('sum(case when two_factor_confirmed_at is not null then 1 else 0 end) as with_2fa')
            ->selectRaw('sum(case when last_login_at >= ? then 1 else 0 end) as logged_in_today', [today()])
            ->whereNull('deleted_at')
            ->first();

        return view('core.dashboard', [
            'staff' => $staff,
            'metrics' => $dashboard->forUser(request()->user()),
            'recentActivity' => auth()->user()?->can('audit.view')
                ? Activity::query()->with('causer')->latest()->limit(8)->get()
                : collect(),
        ]);
    }

    public function metrics(DashboardMetrics $dashboard): View
    {
        Gate::authorize('dashboard.view');
        abort_if(request()->user()->reseller_id !== null, 403);

        return view('core.dashboard-metrics', ['metrics' => $dashboard->forUser(request()->user())]);
    }
}
