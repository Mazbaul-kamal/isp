<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Events\InvoiceGenerated;
use App\Modules\Billing\Models\BillingRun;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\LedgerEntry;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentAllocation;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Mobile\Services\CustomerPush;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Models\SubscriberPackageChange;
use App\Modules\Subscribers\Models\SubscriberShift;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Support\Format;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Invoices, the subscriber ledger and allocation of payments to invoices.
 *
 * Amounts are handled in paisa (integers) and stored as decimal(12,2).
 */
class BillingService
{
    /** How many missed periods one run may catch up for a subscriber. */
    private const MAX_CATCH_UP = 3;

    public function __construct(private SubscriberService $subscribers, private BillingNotifier $notifier) {}

    /**
     * The next billing period of a subscriber, or null when nothing is due on $today.
     *
     * @return array{from: Carbon, to: Carbon, factor: float}|null
     */
    public function nextPeriod(Subscriber $subscriber, Carbon $today, ?Carbon $startFrom = null): ?array
    {
        $from = $startFrom?->copy()->startOfDay() ?? $this->defaultStart($subscriber, $today);

        if ($from->gt($today)) {
            return null;
        }

        if (setting('billing.cycle') === 'fixed_date') {
            $day = max(1, min(28, (int) setting('billing.fixed_day', 1)));
            $boundary = $from->copy()->day($day);

            if ($boundary->lte($from)) {
                $boundary->addMonthNoOverflow();
            }

            $cycleStart = $boundary->copy()->subMonthNoOverflow();
            $to = $boundary->copy()->subDay();
            $factor = ($from->diffInDays($to) + 1) / ($cycleStart->diffInDays($boundary));

            return ['from' => $from, 'to' => $to, 'factor' => min(1.0, $factor)];
        }

        $validity = max(1, (int) ($subscriber->package->validity_days ?? 30));

        if ($validity >= 28) {
            $next = $from->copy()->addMonthNoOverflow();

            if ($subscriber->billing_day) {
                $next->day(min($subscriber->billing_day, $next->daysInMonth));
            }

            if ($next->lte($from)) {
                $next = $from->copy()->addMonthNoOverflow();
            }

            return ['from' => $from, 'to' => $next->subDay(), 'factor' => 1.0];
        }

        return ['from' => $from, 'to' => $from->copy()->addDays($validity - 1), 'factor' => 1.0];
    }

    /**
     * Create the invoice for the subscriber's next period if it is due. Safe to call repeatedly.
     *
     * @param  Carbon|null  $startFrom  Start a new period on this date (used when a line is turned on)
     */
    public function generate(Subscriber $subscriber, ?Carbon $today = null, ?Carbon $startFrom = null): ?Invoice
    {
        $today ??= Carbon::today();

        if ($subscriber->status !== Subscriber::STATUS_ACTIVE || ! $subscriber->package_id) {
            return null;
        }

        $invoice = DB::transaction(function () use ($subscriber, $today, $startFrom): ?Invoice {
            Subscriber::query()->whereKey($subscriber->id)->lockForUpdate()->first();
            $subscriber->loadMissing('package');
            $period = $this->nextPeriod($subscriber, $today, $startFrom);

            if ($period === null || $this->hasInvoiceFor($subscriber, $period['from'])) {
                return null;
            }

            $items = $this->collectItems($subscriber, $period);
            $subtotal = array_sum(array_column($items, 'amount'));
            $discount = min(max(0, $subtotal), $this->paisa($subscriber->monthly_discount));
            $total = max(0, $subtotal - $discount);

            $invoice = new Invoice([
                'subscriber_id' => $subscriber->id,
                'billing_month' => $period['from']->copy()->startOfMonth(),
                'period_from' => $period['from'],
                'period_to' => $period['to'],
                'subtotal' => $this->taka($subtotal),
                'discount' => $this->taka($discount),
                'total' => $this->taka($total),
                'paid' => 0,
                'due' => $this->taka($total),
                'status' => $total > 0 ? Invoice::STATUS_UNPAID : Invoice::STATUS_PAID,
                'due_date' => $period['from']->copy()->addDays((int) setting('billing.grace_days', 3)),
                'created_by' => auth()->id(),
            ]);
            $invoice->save();
            $invoice->forceFill(['number' => $this->number((string) setting('billing.invoice_prefix', 'INV'), $invoice->id)])->saveQuietly();

            foreach ($items as $item) {
                $source = $item['source'];
                $invoice->items()->create([
                    'type' => $item['type'],
                    'description' => $item['description'],
                    'amount' => $this->taka($item['amount']),
                    'source_type' => $source?->getMorphClass(),
                    'source_id' => $source?->getKey(),
                ]);
                $this->markBilled($source, $invoice);
            }

            if ($total > 0) {
                $this->ledger($subscriber, 'debit', $total, __('Bill :number (:period)', ['number' => $invoice->number, 'period' => $invoice->periodLabel()]), $invoice);
            }

            $subscriber->forceFill(['expires_at' => $period['to']])->saveQuietly();
            $this->settle($subscriber);

            return $invoice->refresh();
        });

        if ($invoice) {
            InvoiceGenerated::dispatch($invoice);
            $invoice->refresh();
        }

        if ($invoice && $invoice->isOpen()) {
            $this->notifier->invoice($invoice);
        }

        return $invoice;
    }

    /**
     * Cancel an invoice: its payments become credit again and its extra charges go back to the next bill.
     */
    public function void(Invoice $invoice, string $reason): void
    {
        if ($invoice->isVoid()) {
            throw new InvalidArgumentException(__('This invoice is already void.'));
        }

        DB::transaction(function () use ($invoice, $reason): void {
            $subscriber = $invoice->subscriber;
            Subscriber::query()->whereKey($invoice->subscriber_id)->lockForUpdate()->first();

            $invoice->allocations()->delete();
            $invoice->forceFill([
                'status' => Invoice::STATUS_VOID,
                'paid' => 0,
                'due' => 0,
                'voided_at' => now(),
                'voided_by' => auth()->id(),
                'void_reason' => $reason,
            ])->save();

            foreach ($invoice->items()->get() as $item) {
                $this->unmarkBilled($item);
            }

            if ($this->paisa($invoice->total) > 0) {
                $this->ledger($subscriber, 'credit', $this->paisa($invoice->total), __('Bill :number cancelled', ['number' => $invoice->number]), $invoice);
            }

            $latest = $subscriber->invoices()->where('status', '!=', Invoice::STATUS_VOID)->latest('period_to')->first();

            if (! $latest || $latest->period_to->lt($invoice->period_to)) {
                $subscriber->forceFill(['expires_at' => $latest->period_to ?? $invoice->period_from->copy()->subDay()])->saveQuietly();
            }

            $this->settle($subscriber);
        });
    }

    /**
     * Apply unused verified payments to open invoices, oldest invoice and oldest payment first.
     */
    public function settle(Subscriber $subscriber): void
    {
        $payments = Payment::query()->where('subscriber_id', $subscriber->id)->where('status', Payment::STATUS_VERIFIED)
            ->withSum('allocations', 'amount')->orderBy('id')->get()
            ->map(fn (Payment $p): array => ['payment' => $p, 'left' => $this->paisa($p->amount) - $this->paisa($p->allocations_sum_amount ?? 0)])
            ->filter(fn (array $p): bool => $p['left'] > 0)->values()->all();

        $invoices = Invoice::query()->where('subscriber_id', $subscriber->id)->open()->orderBy('period_from')->orderBy('id')->get();

        foreach ($invoices as $invoice) {
            $due = $this->paisa($invoice->due);

            foreach ($payments as $i => $entry) {
                if ($due <= 0) {
                    break;
                }

                if ($entry['left'] <= 0) {
                    continue;
                }

                $take = min($due, $entry['left']);
                PaymentAllocation::query()->create(['payment_id' => $entry['payment']->id, 'invoice_id' => $invoice->id, 'amount' => $this->taka($take)]);
                $payments[$i]['left'] -= $take;
                $due -= $take;
            }

            $this->recalculate($invoice);
        }
    }

    /**
     * Refresh paid, due and status from the allocations.
     */
    public function recalculate(Invoice $invoice): void
    {
        if ($invoice->isVoid()) {
            return;
        }

        $paid = $this->paisa($invoice->allocations()->sum('amount'));
        $total = $this->paisa($invoice->total);
        $due = max(0, $total - $paid);

        $invoice->forceFill([
            'paid' => $this->taka($paid),
            'due' => $this->taka($due),
            'status' => $due === 0 ? Invoice::STATUS_PAID : ($paid > 0 ? Invoice::STATUS_PARTIAL : Invoice::STATUS_UNPAID),
        ])->save();
    }

    /**
     * Add a ledger line and keep subscribers.balance in step (positive = advance, negative = due).
     */
    public function ledger(Subscriber $subscriber, string $type, int $paisa, string $description, ?Model $source = null): LedgerEntry
    {
        $current = $this->paisa(Subscriber::query()->whereKey($subscriber->id)->value('balance'));
        $balance = $type === 'credit' ? $current + $paisa : $current - $paisa;

        $subscriber->forceFill(['balance' => $this->taka($balance)])->saveQuietly();

        return LedgerEntry::query()->create([
            'subscriber_id' => $subscriber->id,
            'type' => $type,
            'amount' => $this->taka($paisa),
            'balance_after' => $this->taka($balance),
            'description' => $description,
            'source_type' => $source?->getMorphClass(),
            'source_id' => $source?->getKey(),
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Daily run: bill every active subscriber whose period has started, remind, then disconnect overdue lines.
     */
    public function run(string $trigger = 'schedule', ?Carbon $today = null): BillingRun
    {
        $today ??= Carbon::today();
        $created = 0;
        $amount = 0;

        Subscriber::query()->where('status', Subscriber::STATUS_ACTIVE)->whereNotNull('package_id')->with('package')
            ->chunkById(200, function ($subscribers) use ($today, &$created, &$amount): void {
                foreach ($subscribers as $subscriber) {
                    for ($i = 0; $i < self::MAX_CATCH_UP; $i++) {
                        $invoice = $this->generate($subscriber, $today);

                        if (! $invoice) {
                            break;
                        }

                        $created++;
                        $amount += $this->paisa($invoice->total);
                    }
                }
            });

        $reminded = $this->remind($today);
        $disconnected = $this->enforce($today);

        return BillingRun::query()->create([
            'run_date' => $today,
            'invoices_created' => $created,
            'amount' => $this->taka($amount),
            'disconnected' => $disconnected,
            'reminders_sent' => $reminded,
            'trigger' => $trigger,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * SMS a reminder for open bills due within the reminder window (once per invoice).
     */
    public function remind(Carbon $today): int
    {
        $count = 0;

        Invoice::query()->open()->whereNull('reminded_at')
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $today->copy()->addDays((int) setting('billing.reminder_days', 1)))
            ->with('subscriber')
            ->chunkById(200, function ($invoices) use (&$count): void {
                foreach ($invoices as $invoice) {
                    $invoice->forceFill(['reminded_at' => now()])->saveQuietly();

                    CustomerPush::notify(Subscriber::query()->whereKey($invoice->subscriber_id), 'bill_due');
                    if ($this->notifier->reminder($invoice)) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    /**
     * Expire (disconnect) active subscribers who have a bill past its due date.
     */
    public function enforce(Carbon $today): int
    {
        if (! setting('billing.auto_disconnect', true)) {
            return 0;
        }

        $count = 0;

        Subscriber::query()->where('status', Subscriber::STATUS_ACTIVE)
            ->whereHas('invoices', fn ($q) => $q->open()->whereDate('due_date', '<', $today))
            ->with('package')
            ->chunkById(200, function ($subscribers) use (&$count): void {
                foreach ($subscribers as $subscriber) {
                    $this->subscribers->changeStatus($subscriber, Subscriber::STATUS_EXPIRED, __('Bill overdue'));
                    $this->notifier->disconnected($subscriber, $this->outstanding($subscriber));
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Total of all open invoices, in paisa.
     */
    public function outstanding(Subscriber $subscriber): int
    {
        return $this->paisa(Invoice::query()->where('subscriber_id', $subscriber->id)->open()->sum('due'));
    }

    public function hasOverdue(Subscriber $subscriber): bool
    {
        return Invoice::query()->where('subscriber_id', $subscriber->id)->overdue()->exists();
    }

    public function paisa(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public function taka(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    public function number(string $prefix, int $id): string
    {
        return $prefix.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    private function defaultStart(Subscriber $subscriber, Carbon $today): Carbon
    {
        $last = $subscriber->invoices()->where('status', '!=', Invoice::STATUS_VOID)->latest('period_to')->first();

        if ($last) {
            return $last->period_to->copy()->addDay();
        }

        if ($subscriber->expires_at) {
            return $subscriber->expires_at->copy()->addDay()->startOfDay();
        }

        return ($subscriber->connection_date ?? $today)->copy()->startOfDay();
    }

    private function hasInvoiceFor(Subscriber $subscriber, Carbon $from): bool
    {
        return $subscriber->invoices()->where('status', '!=', Invoice::STATUS_VOID)->whereDate('period_from', $from)->exists();
    }

    /**
     * @param  array{from: Carbon, to: Carbon, factor: float}  $period
     * @return list<array{type: string, description: string, amount: int, source: Model|null}>
     */
    private function collectItems(Subscriber $subscriber, array $period): array
    {
        $package = $subscriber->package;
        $label = Format::date($period['from']).' – '.Format::date($period['to']);
        $items = [[
            'type' => 'package',
            'description' => ($package->name ?? __('Package')).' ('.$label.')'.($period['factor'] < 1 ? ' · '.__('pro-rata') : ''),
            'amount' => (int) round($this->paisa($package->price ?? 0) * $period['factor']),
            'source' => $package,
        ]];

        foreach ($subscriber->packageChanges()->whereNull('billed_at')->where('prorata_amount', '!=', 0)->with(['fromPackage', 'toPackage'])->reorder('id')->get() as $change) {
            $items[] = [
                'type' => 'prorata',
                'description' => __('Package change :from → :to (:days days)', [
                    'from' => $change->fromPackage->name ?? '—',
                    'to' => $change->toPackage->name ?? '—',
                    'days' => $change->days_remaining,
                ]),
                'amount' => $this->paisa($change->prorata_amount),
                'source' => $change,
            ];
        }

        foreach ($subscriber->shifts()->whereNull('billed_at')->where('charge', '>', 0)->reorder('id')->get() as $shift) {
            $items[] = ['type' => 'shift', 'description' => __('Shifting charge'), 'amount' => $this->paisa($shift->charge), 'source' => $shift];
        }

        foreach ($subscriber->charges()->whereNull('invoice_id')->orderBy('id')->get() as $charge) {
            $items[] = ['type' => $charge->type, 'description' => $charge->description, 'amount' => $this->paisa($charge->amount), 'source' => $charge];
        }

        $connection = ConnectionRequest::query()->where('subscriber_id', $subscriber->id)->whereNull('charge_billed_at')->first();

        if ($connection && ($due = $this->paisa($connection->connection_charge) - $this->paisa($connection->charge_paid)) > 0) {
            $items[] = ['type' => 'connection', 'description' => __('Connection charge (due)'), 'amount' => $due, 'source' => $connection];
        }

        return $items;
    }

    private function markBilled(?Model $source, Invoice $invoice): void
    {
        match (true) {
            $source instanceof SubscriberPackageChange, $source instanceof SubscriberShift => $source->forceFill(['billed_at' => now()])->save(),
            $source instanceof SubscriberCharge => $source->forceFill(['invoice_id' => $invoice->id])->save(),
            $source instanceof ConnectionRequest => $source->forceFill(['charge_billed_at' => now()])->saveQuietly(),
            default => null,
        };
    }

    private function unmarkBilled(InvoiceItem $item): void
    {
        $source = $item->source_type && $item->source_id ? $item->source()->first() : null;

        match (true) {
            $source instanceof SubscriberPackageChange, $source instanceof SubscriberShift => $source->forceFill(['billed_at' => null])->save(),
            $source instanceof SubscriberCharge => $source->forceFill(['invoice_id' => null])->save(),
            $source instanceof ConnectionRequest => $source->forceFill(['charge_billed_at' => null])->saveQuietly(),
            default => null,
        };
    }
}
