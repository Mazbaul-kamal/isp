<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Events\PaymentVerified;
use App\Modules\Billing\Events\PaymentVoided;
use App\Modules\Billing\Models\CollectorSubmission;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Receiving, verifying, rejecting and voiding payments.
 *
 * Cash is verified on receipt (the collector answers for it through cash submissions).
 * Wallet and bank payments taken by someone without `payments.verify` wait in the
 * verification queue. A verified payment goes to the ledger, is allocated to open
 * invoices and turns an expired (disconnected) line back on once nothing is overdue.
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
    public function receive(Subscriber $subscriber, array $data, string $source = 'counter', ?User $by = null): Payment
    {
        $by ??= auth()->user() instanceof User ? auth()->user() : null;

        if ($this->billing->paisa($data['amount']) <= 0) {
            throw new InvalidArgumentException(__('The amount must be more than zero.'));
        }

        $verified = in_array($data['method'], Payment::INSTANT_METHODS, true) || (bool) $by?->can('payments.verify');

        $payment = DB::transaction(function () use ($subscriber, $data, $source, $by, $verified): Payment {
            Subscriber::query()->whereKey($subscriber->id)->lockForUpdate()->first();

            $payment = Payment::query()->create([
                'subscriber_id' => $subscriber->id,
                'amount' => $this->billing->taka($this->billing->paisa($data['amount'])),
                'method' => $data['method'],
                'trx_id' => $data['trx_id'] ?? null,
                'sender_number' => $data['sender_number'] ?? null,
                'status' => Payment::STATUS_PENDING,
                'source' => $source,
                'gateway' => 'manual',
                'collected_by' => $by?->id,
                'collected_at' => isset($data['collected_at']) ? Carbon::parse($data['collected_at']) : now(),
                'note' => $data['note'] ?? null,
            ]);
            $payment->forceFill(['receipt_no' => $this->billing->number((string) setting('billing.receipt_prefix', 'RCP'), $payment->id)])->saveQuietly();

            if ($verified) {
                $this->apply($payment, $subscriber, $by);
            }

            return $payment;
        });

        if ($payment->isVerified()) {
            $this->notifier->payment($payment, $this->billing->outstanding($subscriber));
        }

        return $payment;
    }

    /**
     * Confirm a payment from the verification queue.
     */
    public function verify(Payment $payment, ?User $by = null): void
    {
        if (! $payment->isPending()) {
            throw new InvalidArgumentException(__('Only waiting payments can be verified.'));
        }

        $by ??= auth()->user() instanceof User ? auth()->user() : null;

        DB::transaction(function () use ($payment, $by): void {
            $subscriber = $payment->subscriber;
            Subscriber::query()->whereKey($payment->subscriber_id)->lockForUpdate()->first();
            $this->apply($payment, $subscriber, $by);
        });

        $this->notifier->payment($payment, $this->billing->outstanding($payment->subscriber));
    }

    /**
     * Refuse a payment from the verification queue (transaction not found, wrong amount…).
     */
    public function reject(Payment $payment, string $reason): void
    {
        if (! $payment->isPending()) {
            throw new InvalidArgumentException(__('Only waiting payments can be rejected.'));
        }

        $payment->forceFill([
            'status' => Payment::STATUS_REJECTED,
            'reject_reason' => $reason,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ])->save();
    }

    /**
     * Cancel a payment (wrong entry): its allocations are undone and the amount is debited back.
     */
    public function void(Payment $payment, string $reason): void
    {
        if ($payment->status === Payment::STATUS_VOID) {
            throw new InvalidArgumentException(__('This payment is already void.'));
        }

        if ($payment->submission && ! $payment->submission->isPending()) {
            throw new InvalidArgumentException(__('This cash was already handed over to the office and cannot be cancelled.'));
        }

        DB::transaction(function () use ($payment, $reason): void {
            $subscriber = $payment->subscriber;
            Subscriber::query()->whereKey($payment->subscriber_id)->lockForUpdate()->first();

            $wasVerified = $payment->isVerified();
            $submission = $payment->submission;
            $invoiceIds = $payment->allocations()->pluck('invoice_id');
            $payment->allocations()->delete();
            $payment->forceFill(['status' => Payment::STATUS_VOID, 'voided_at' => now(), 'void_reason' => $reason, 'submission_id' => null])->save();

            if ($wasVerified) {
                $this->billing->ledger($subscriber, 'debit', $this->billing->paisa($payment->amount), __('Payment :receipt cancelled', ['receipt' => $payment->receipt_no]), $payment);
            }

            if ($submission) {
                $this->refreshSubmission($submission);
            }

            PaymentVoided::dispatch($payment, $wasVerified);

            Invoice::query()->whereIn('id', $invoiceIds)->get()->each(fn (Invoice $invoice) => $this->billing->recalculate($invoice));
            $this->billing->settle($subscriber);
        });
    }

    /**
     * Cash the collector holds that is not yet handed over.
     *
     * @return array{amount: float, count: int}
     */
    public function cashInHand(User $collector): array
    {
        $query = $this->cashInHandQuery($collector);

        return ['amount' => (float) (clone $query)->sum('amount'), 'count' => (clone $query)->count()];
    }

    /**
     * Hand over all cash in hand to the office.
     */
    public function submit(User $collector, ?string $note = null): CollectorSubmission
    {
        return DB::transaction(function () use ($collector, $note): CollectorSubmission {
            $payments = $this->cashInHandQuery($collector)->lockForUpdate()->get();

            if ($payments->isEmpty()) {
                throw new InvalidArgumentException(__('There is no cash to submit.'));
            }

            $submission = CollectorSubmission::query()->create([
                'collector_id' => $collector->id,
                'amount' => $this->billing->taka($payments->sum(fn (Payment $p): int => $this->billing->paisa($p->amount))),
                'payments_count' => $payments->count(),
                'status' => CollectorSubmission::STATUS_PENDING,
                'note' => $note,
            ]);
            $submission->forceFill(['number' => $this->billing->number('CS', $submission->id)])->saveQuietly();
            Payment::query()->whereKey($payments->modelKeys())->update(['submission_id' => $submission->id]);

            return $submission;
        });
    }

    /**
     * The office counts the cash and records what it actually got.
     */
    public function receiveSubmission(CollectorSubmission $submission, float|string $receivedAmount, ?string $note = null): void
    {
        if (! $submission->isPending()) {
            throw new InvalidArgumentException(__('This submission was already received.'));
        }

        $submission->forceFill([
            'status' => CollectorSubmission::STATUS_RECEIVED,
            'received_amount' => $this->billing->taka($this->billing->paisa($receivedAmount)),
            'received_by' => auth()->id(),
            'received_at' => now(),
            'receive_note' => $note,
        ])->save();
    }

    /**
     * @return Builder<Payment>
     */
    private function cashInHandQuery(User $collector): Builder
    {
        return Payment::query()->where('collected_by', $collector->id)->where('method', 'cash')
            ->where('status', Payment::STATUS_VERIFIED)->whereNull('submission_id');
    }

    private function refreshSubmission(CollectorSubmission $submission): void
    {
        $payments = $submission->payments()->get();

        if ($payments->isEmpty()) {
            $submission->delete();

            return;
        }

        $submission->forceFill([
            'amount' => $this->billing->taka($payments->sum(fn (Payment $p): int => $this->billing->paisa($p->amount))),
            'payments_count' => $payments->count(),
        ])->save();
    }

    /**
     * Mark verified, credit the ledger, allocate to bills and reconnect if cleared.
     */
    private function apply(Payment $payment, Subscriber $subscriber, ?User $by): void
    {
        $payment->forceFill(['status' => Payment::STATUS_VERIFIED, 'verified_by' => $by?->id, 'verified_at' => now()])->save();

        $this->billing->ledger($subscriber, 'credit', $this->billing->paisa($payment->amount), __('Payment :receipt (:method)', [
            'receipt' => $payment->receipt_no,
            'method' => __(Payment::METHODS[$payment->method] ?? $payment->method),
        ]), $payment);

        $this->billing->settle($subscriber);
        PaymentVerified::dispatch($payment);
        $this->reconnectIfCleared($subscriber->refresh());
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
