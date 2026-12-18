<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Receiving and voiding payments. A verified payment goes to the ledger, is allocated
 * to open invoices, and turns an expired (disconnected) line back on once nothing is overdue.
 */
class PaymentService
{
    public function __construct(
        private BillingService $billing,
        private SubscriberService $subscribers,
        private BillingNotifier $notifier,
    ) {}

    /**
     * @param  array{amount: float|int|string, method: string, trx_id?: string|null, sender_number?: string|null, collected_at?: string|null, note?: string|null}  $data
     */
    public function receive(Subscriber $subscriber, array $data): Payment
    {
        if ($this->billing->paisa($data['amount']) <= 0) {
            throw new InvalidArgumentException(__('The amount must be more than zero.'));
        }

        $payment = DB::transaction(function () use ($subscriber, $data): Payment {
            Subscriber::query()->whereKey($subscriber->id)->lockForUpdate()->first();

            $payment = Payment::query()->create([
                'subscriber_id' => $subscriber->id,
                'amount' => $this->billing->taka($this->billing->paisa($data['amount'])),
                'method' => $data['method'],
                'trx_id' => $data['trx_id'] ?? null,
                'sender_number' => $data['sender_number'] ?? null,
                'status' => Payment::STATUS_VERIFIED,
                'collected_by' => auth()->id(),
                'verified_by' => auth()->id(),
                'collected_at' => isset($data['collected_at']) ? Carbon::parse($data['collected_at']) : now(),
                'verified_at' => now(),
                'note' => $data['note'] ?? null,
            ]);
            $payment->forceFill(['receipt_no' => $this->billing->number((string) setting('billing.receipt_prefix', 'RCP'), $payment->id)])->saveQuietly();

            $this->billing->ledger($subscriber, 'credit', $this->billing->paisa($payment->amount), __('Payment :receipt (:method)', [
                'receipt' => $payment->receipt_no,
                'method' => __(Payment::METHODS[$payment->method] ?? $payment->method),
            ]), $payment);

            $this->billing->settle($subscriber);
            $this->reconnectIfCleared($subscriber->refresh());

            return $payment;
        });

        $this->notifier->payment($payment, $this->billing->outstanding($subscriber));

        return $payment;
    }

    /**
     * Cancel a payment (wrong entry): its allocations are undone and the amount is debited back.
     */
    public function void(Payment $payment, string $reason): void
    {
        if ($payment->status === Payment::STATUS_VOID) {
            throw new InvalidArgumentException(__('This payment is already void.'));
        }

        DB::transaction(function () use ($payment, $reason): void {
            $subscriber = $payment->subscriber;
            Subscriber::query()->whereKey($payment->subscriber_id)->lockForUpdate()->first();

            $wasVerified = $payment->isVerified();
            $invoiceIds = $payment->allocations()->pluck('invoice_id');
            $payment->allocations()->delete();
            $payment->forceFill(['status' => Payment::STATUS_VOID, 'voided_at' => now(), 'void_reason' => $reason])->save();

            if ($wasVerified) {
                $this->billing->ledger($subscriber, 'debit', $this->billing->paisa($payment->amount), __('Payment :receipt cancelled', ['receipt' => $payment->receipt_no]), $payment);
            }

            Invoice::query()->whereIn('id', $invoiceIds)->get()->each(fn (Invoice $invoice) => $this->billing->recalculate($invoice));
            $this->billing->settle($subscriber);
        });
    }

    /**
     * Turn a billing-expired line back on when no bill is overdue any more.
     */
    private function reconnectIfCleared(Subscriber $subscriber): void
    {
        if ($subscriber->status !== Subscriber::STATUS_EXPIRED || $this->billing->hasOverdue($subscriber)) {
            return;
        }

        $fee = $this->billing->paisa(setting('billing.reconnection_fee', 0));

        if ($fee > 0) {
            SubscriberCharge::query()->create([
                'subscriber_id' => $subscriber->id,
                'type' => 'reconnection',
                'description' => __('Reconnection fee'),
                'amount' => $this->billing->taka($fee),
                'created_by' => auth()->id(),
            ]);
        }

        $this->subscribers->changeStatus($subscriber, Subscriber::STATUS_ACTIVE, __('Bill paid'));
    }
}
