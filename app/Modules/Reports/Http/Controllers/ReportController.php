<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\DataTables\ProfitDataTable;
use App\Modules\Billing\DataTables\InvoiceDataTable;
use App\Modules\Billing\DataTables\PaymentDataTable;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Inventory\DataTables\InventoryItemDataTable;
use App\Modules\Reports\DataTables\AgingDataTable;
use App\Modules\Reports\DataTables\CollectorDataTable;
use App\Modules\Reports\DataTables\SubscriberStatusDataTable;
use App\Modules\Reports\DataTables\TicketSlaDataTable;
use App\Modules\Subscribers\DataTables\NetworkSyncLogDataTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const REPORTS = [
        'billing' => ['Billing register', 'billing', 'billing.view', InvoiceDataTable::class, 'receipt'],
        'collections' => ['Collection register', 'billing', 'payments.view', PaymentDataTable::class, 'cash-coin'],
        'aging' => ['Dues aging', 'billing', 'billing.view', AgingDataTable::class, 'calendar-range'],
        'active' => ['Active subscribers', 'subscribers', 'subscribers.view', SubscriberStatusDataTable::class, 'person-check'],
        'expired' => ['Expired subscribers', 'subscribers', 'subscribers.view', SubscriberStatusDataTable::class, 'person-dash'],
        'zone-revenue' => ['Zone revenue and profit', 'accounts', 'accounts.view', ProfitDataTable::class, 'geo-alt'],
        'collectors' => ['Collector performance', 'billing', 'payments.view', CollectorDataTable::class, 'people'],
        'ticket-sla' => ['Ticket SLA', 'support', 'tickets.view', TicketSlaDataTable::class, 'stopwatch'],
        'router-sync' => ['Router Sync Log', 'subscribers', 'subscribers.sync', NetworkSyncLogDataTable::class, 'hdd-network'],
        'inventory' => ['Inventory', 'inventory', 'inventory.view', InventoryItemDataTable::class, 'boxes'],
    ];

    public function index(ModuleRegistry $modules): View
    {
        abort_if(request()->user()->reseller_id !== null, 403);
        $reports = array_filter(self::REPORTS, fn (array $report): bool => $modules->isEnabled($report[1]) && Gate::allows($report[2]));

        return view('reports.index', compact('reports'));
    }

    public function show(string $report, Request $request, ModuleRegistry $modules): View|Response
    {
        abort_if($request->user()->reseller_id !== null, 403);
        $definition = self::REPORTS[$report] ?? null;
        abort_unless($definition && $modules->isEnabled($definition[1]), 404);
        [$label, , $permission, $class] = $definition;
        Gate::authorize($permission);
        $table = app($class);
        if ($table instanceof SubscriberStatusDataTable) {
            $table->status = $report;
        }

        return $table->respond($request) ?? view('reports.show', ['title' => __($label), 'table' => $table]);
    }
}
