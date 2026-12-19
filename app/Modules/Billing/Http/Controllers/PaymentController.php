<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\DataTables\PaymentDataTable;
use App\Modules\Billing\Http\Requests\PaymentRequest;
use App\Modules\Billing\Http\Requests\VoidRequest;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private BillingService $billing) {}

    public function index(Request $request, PaymentDataTable $table): Response|View
    {
        Gate::authorize('payments.view');

        $today = Payment::query()->where('status', Payment::STATUS_VERIFIED)->whereDate('collected_at', Carbon::today())
            ->whereHas('subscriber', fn (Builder $q) => $q->withTrashed()->inSelectedZone());
        $month = Payment::query()->where('status', Payment::STATUS_VERIFIED)->where('collected_at', '>=', Carbon::today()->startOfMonth())
            ->whereHas('subscriber', fn (Builder $q) => $q->withTrashed()->inSelectedZone());

        return $table->respond($request) ?? view('billing.payments.index', [
            'table' => $table,
            'todayTotal' => (float) (clone $today)->sum('amount'),
            'todayCount' => (clone $today)->count(),
            'monthTotal' => (float) (clone $month)->sum('amount'),
            'byMethod' => (clone $month)->selectRaw('method, SUM(amount) as total')->groupBy('method')->pluck('total', 'method')->all(),
        ]);
    }

    public function create(Request $request, Subscriber $subscriber): View
    {
        Gate::authorize('payments.collect');
        $outstanding = $this->billing->outstanding($subscriber) / 100;

        return view('billing.payments.create', [
            'subscriber' => $subscriber->load('package'),
            'outstanding' => $outstanding,
            'openInvoices' => $subscriber->invoices()->open()->orderBy('period_from')->get(),
            'amount' => $outstanding > 0 ? $outstanding : (float) ($subscriber->package->price ?? 0),
        ]);
    }

    public function store(PaymentRequest $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        try {
            $payment = $this->payments->receive($subscriber->load('package'), $request->validated());
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        if ($payment->isPending()) {
            return $this->done($request, __('Payment :receipt saved. It is added to the bill after it is verified.', ['receipt' => $payment->receipt_no]), route('subscribers.show', [$subscriber, 'tab' => 'billing']));
        }

        $due = $this->billing->outstanding($subscriber) / 100;

        return $this->done($request, __('Payment :amount received. Receipt :receipt.', ['amount' => Format::money($payment->amount), 'receipt' => $payment->receipt_no])
            .($due > 0 ? ' '.__('Still due: :amount.', ['amount' => Format::money($due)]) : ''), route('subscribers.show', [$subscriber, 'tab' => 'billing']));
    }

    public function voidForm(Payment $payment): View
    {
        Gate::authorize('payments.void');
        abort_if($payment->status === Payment::STATUS_VOID, 404);

        return view('billing.payments.void', ['payment' => $payment->load('subscriber', 'invoices')]);
    }

    public function void(VoidRequest $request, Payment $payment): JsonResponse|RedirectResponse
    {
        try {
            $this->payments->void($payment, $request->validated('reason'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Payment :receipt cancelled.', ['receipt' => $payment->receipt_no]));
    }
}
