<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\DataTables\InvoiceDataTable;
use App\Modules\Billing\Http\Requests\VoidRequest;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use App\Support\Pdf\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request, InvoiceDataTable $table): Response|View
    {
        Gate::authorize('billing.view');

        return $table->respond($request) ?? view('billing.invoices.index', ['table' => $table, 'stats' => InvoiceDataTable::stats()]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('billing.view');

        return view('billing.invoices.show', [
            'invoice' => $invoice->load(['subscriber.package', 'subscriber.zone', 'items', 'payments.collector:id,name', 'creator:id,name', 'voider:id,name']),
        ]);
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        Gate::authorize('billing.view');
        $invoice->load(['subscriber.package', 'subscriber.zone', 'items', 'payments']);

        return $pdf->inline('billing.invoices.pdf', [
            'invoice' => $invoice,
            'title' => __('Invoice').' '.$invoice->number,
            'previousDue' => (float) Invoice::query()->where('subscriber_id', $invoice->subscriber_id)->open()->whereKeyNot($invoice->id)->where('period_from', '<', $invoice->period_from)->sum('due'),
        ], $invoice->number.'.pdf');
    }

    public function voidForm(Invoice $invoice): View
    {
        Gate::authorize('billing.void');
        abort_if($invoice->isVoid(), 404);

        return view('billing.invoices.void', ['invoice' => $invoice]);
    }

    public function void(VoidRequest $request, Invoice $invoice): JsonResponse|RedirectResponse
    {
        try {
            $this->billing->void($invoice, $request->validated('reason'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Invoice :number cancelled.', ['number' => $invoice->number]), route('invoices.show', $invoice));
    }

    /**
     * Bill the subscriber's next period now, if it has started.
     */
    public function generate(Request $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        Gate::authorize('billing.generate');

        if ($subscriber->status !== Subscriber::STATUS_ACTIVE) {
            return $this->failed($request, __('Only active connections are billed.'));
        }

        $invoice = $this->billing->generate($subscriber->load('package'));

        if (! $invoice) {
            $next = $this->billing->nextPeriod($subscriber, Carbon::today()->addYears(5));

            return $this->failed($request, $next
                ? __('No bill is due yet. The next bill is on :date.', ['date' => Format::date($next['from'])])
                : __('No bill is due yet.'));
        }

        return $this->done($request, __('Invoice :number created.', ['number' => $invoice->number]), route('invoices.show', $invoice));
    }
}
