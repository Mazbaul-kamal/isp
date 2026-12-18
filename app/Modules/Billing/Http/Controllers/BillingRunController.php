<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\BillingRun;
use App\Modules\Billing\Services\BillingService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingRunController extends Controller
{
    public function index(): View
    {
        Gate::authorize('billing.generate');

        return view('billing.runs.index', [
            'runs' => BillingRun::query()->with('user:id,name')->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request, BillingService $billing): JsonResponse|RedirectResponse
    {
        Gate::authorize('billing.generate');
        $run = $billing->run('manual');

        return $this->done($request, __('Billing run finished: :invoices new bills (:amount), :reminders reminders, :disconnected disconnected.', [
            'invoices' => Format::number($run->invoices_created),
            'amount' => Format::money($run->amount),
            'reminders' => Format::number($run->reminders_sent),
            'disconnected' => Format::number($run->disconnected),
        ]), route('billing-runs.index'));
    }
}
