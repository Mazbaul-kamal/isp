<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\DataTables\PendingPaymentDataTable;
use App\Modules\Billing\Http\Requests\VoidRequest;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The queue of bKash / Nagad / Rocket / bank payments waiting to be confirmed.
 */
class PaymentVerificationController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request, PendingPaymentDataTable $table): Response|View
    {
        Gate::authorize('payments.verify');

        return $table->respond($request) ?? view('billing.payments.verification', [
            'table' => $table,
            'waiting' => Payment::query()->where('status', Payment::STATUS_PENDING)->count(),
            'waitingAmount' => (float) Payment::query()->where('status', Payment::STATUS_PENDING)->sum('amount'),
        ]);
    }

    public function verify(Request $request, Payment $payment): JsonResponse|RedirectResponse
    {
        Gate::authorize('payments.verify');

        try {
            $this->payments->verify($payment);
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Payment :receipt verified: :amount added to :name.', [
            'receipt' => $payment->receipt_no,
            'amount' => Format::money($payment->amount),
            'name' => $payment->subscriber->name ?? '',
        ]));
    }

    public function rejectForm(Payment $payment): View
    {
        Gate::authorize('payments.verify');
        abort_unless($payment->isPending(), 404);

        return view('billing.payments.reject', ['payment' => $payment->load('subscriber')]);
    }

    public function reject(VoidRequest $request, Payment $payment): JsonResponse|RedirectResponse
    {
        Gate::authorize('payments.verify');

        try {
            $this->payments->reject($payment, $request->validated('reason'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Payment :receipt rejected.', ['receipt' => $payment->receipt_no]));
    }
}
