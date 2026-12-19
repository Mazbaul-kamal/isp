<?php

namespace App\Modules\Resellers\Services;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Services\UserService;
use App\Modules\Network\Models\Package;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Models\ResellerPackagePrice;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Reseller accounts, their prepaid balance and statement.
 *
 * Money moves in paisa, like billing. Every balance change goes through record(),
 * which locks the reseller row and writes one statement line with the new balance.
 */
class ResellerService
{
    public function __construct(
        private BillingService $billing,
        private PaymentService $payments,
        private UserService $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Reseller fields plus optional login_email, login_phone and login_password
     */
    public function create(array $data): Reseller
    {
        return DB::transaction(function () use ($data): Reseller {
            $reseller = Reseller::query()->create($data);
            $reseller->forceFill(['code' => $this->billing->number('RS', $reseller->id)])->saveQuietly();

            if (! empty($data['login_email'])) {
                $this->addLogin($reseller, [
                    'email' => (string) $data['login_email'],
                    'phone' => $data['login_phone'] ?? null,
                    'password' => (string) $data['login_password'],
                ]);
            }

            return $reseller;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Reseller $reseller, array $data): Reseller
    {
        return DB::transaction(function () use ($reseller, $data): Reseller {
            $reseller->update($data);

            if (! empty($data['login_email'])) {
                $this->addLogin($reseller, [
                    'email' => (string) $data['login_email'],
                    'phone' => $data['login_phone'] ?? null,
                    'password' => (string) $data['login_password'],
                ]);
            }

            // A suspended reseller cannot sign in to the panel.
            $reseller->users()->update(['status' => $reseller->isActive() ? User::STATUS_ACTIVE : User::STATUS_INACTIVE]);

            return $reseller;
        });
    }

    /**
     * Soft delete. The reseller's subscribers stay; its logins are switched off.
     */
    public function delete(Reseller $reseller): void
    {
        DB::transaction(function () use ($reseller): void {
            $reseller->users()->update(['status' => User::STATUS_INACTIVE]);
            $reseller->delete();
        });
    }

    /**
     * @param  array{email: string, phone?: string|null, password: string}  $login
     */
    public function addLogin(Reseller $reseller, array $login): User
    {
        $user = $this->users->create([
            'name' => $reseller->name,
            'email' => $login['email'],
            'phone' => $login['phone'] ?? null,
            'password' => $login['password'],
            'status' => $reseller->isActive() ? User::STATUS_ACTIVE : User::STATUS_INACTIVE,
            'roles' => ['Reseller'],
        ]);
        $user->forceFill(['reseller_id' => $reseller->id])->save();

        return $user;
    }

    /**
     * Money the reseller paid us, added to its balance.
     */
    public function recharge(Reseller $reseller, float|string $amount, string $method, ?string $reference = null, ?string $note = null): ResellerTransaction
    {
        $paisa = $this->billing->paisa($amount);

        if ($paisa <= 0) {
            throw new InvalidArgumentException(__('The amount must be more than zero.'));
        }

        return DB::transaction(fn (): ResellerTransaction => $this->record($reseller, 'recharge', $paisa, $note ?: __('Balance recharge (:method)', [
            'method' => __(ResellerTransaction::RECHARGE_METHODS[$method] ?? $method),
        ]), ['method' => $method, 'reference' => $reference]));
    }

    /**
     * Manual correction; a negative amount takes money off the balance.
     */
    public function adjust(Reseller $reseller, float|string $amount, string $note): ResellerTransaction
    {
        $paisa = $this->billing->paisa($amount);

        if ($paisa === 0) {
            throw new InvalidArgumentException(__('The amount cannot be zero.'));
        }

        return DB::transaction(fn (): ResellerTransaction => $this->record($reseller, 'adjustment', $paisa, $note));
    }

    /**
     * Replace the reseller's own package prices. Rows without a wholesale price are removed.
     *
     * @param  array<int|string, array{wholesale_price?: string|float|null, retail_price?: string|float|null}>  $prices  Keyed by package id
     */
    public function savePrices(Reseller $reseller, array $prices): void
    {
        DB::transaction(function () use ($reseller, $prices): void {
            foreach ($prices as $packageId => $row) {
                $wholesale = $row['wholesale_price'] ?? null;

                if ($wholesale === null || $wholesale === '') {
                    $reseller->prices()->where('package_id', $packageId)->delete();

                    continue;
                }

                $retail = $row['retail_price'] ?? null;
                $reseller->prices()->updateOrCreate(['package_id' => (int) $packageId], [
                    'wholesale_price' => $this->billing->taka($this->billing->paisa($wholesale)),
                    'retail_price' => $retail === null || $retail === '' ? null : $this->billing->taka($this->billing->paisa($retail)),
                ]);
            }
        });
    }

    /**
     * What we charge this reseller for one full period of the package, in paisa.
     * An explicit wholesale price wins; otherwise the package price less the commission rate.
     */
    public function wholesale(Reseller $reseller, Package $package, ?ResellerPackagePrice $price = null): int
    {
        $price ??= $reseller->prices()->where('package_id', $package->id)->first();

        if ($price) {
            return $this->billing->paisa($price->wholesale_price);
        }

        return (int) round($this->billing->paisa($package->price) * (1 - (float) $reseller->commission_rate / 100));
    }

    /**
     * Price list the reseller sees: every active package with its wholesale and suggested retail price (taka).
     *
     * @return Collection<int, array{package: Package, wholesale: string, retail: string, margin: string, custom: bool}>
     */
    public function priceList(Reseller $reseller): Collection
    {
        $custom = $reseller->prices()->get()->keyBy('package_id');

        return Package::query()->active()->orderBy('sort_order')->orderBy('price')->get()
            ->map(function (Package $package) use ($reseller, $custom): array {
                $price = $custom->get($package->id);
                $wholesale = $this->wholesale($reseller, $package, $price);
                $retail = $this->billing->paisa($price && $price->retail_price !== null ? $price->retail_price : $package->price);

                return [
                    'package' => $package,
                    'wholesale' => $this->billing->taka($wholesale),
                    'retail' => $this->billing->taka($retail),
                    'margin' => $this->billing->taka($retail - $wholesale),
                    'custom' => $price !== null,
                ];
            });
    }

    /**
     * What renewing the subscriber now would cost the reseller (all open bills).
     *
     * @return array{due: int, cost: int, commission: int, invoices: Collection<int, Invoice>}
     */
    public function quote(Reseller $reseller, Subscriber $subscriber): array
    {
        $invoices = Invoice::query()->where('subscriber_id', $subscriber->id)->open()
            ->with('items')->orderBy('period_from')->get();
        $due = 0;
        $commission = 0;
        $packages = Package::query()->withTrashed()
            ->whereIn('id', $invoices->flatMap(fn (Invoice $i) => $i->items->where('type', 'package')->pluck('source_id'))->filter()->unique())
            ->get()->keyBy('id');

        foreach ($invoices as $invoice) {
            $invoiceDue = $this->billing->paisa($invoice->due);
            $margin = 0;

            foreach ($invoice->items->where('type', 'package') as $item) {
                /** @var InvoiceItem $item */
                $package = $packages->get($item->source_id);
                $listPrice = $package ? $this->billing->paisa($package->price) : 0;

                if ($package && $listPrice > 0) {
                    $share = 1 - $this->wholesale($reseller, $package) / $listPrice;
                    $margin += (int) round($this->billing->paisa($item->amount) * $share);
                }
            }

            $due += $invoiceDue;
            $commission += max(0, min($invoiceDue, $margin));
        }

        return ['due' => $due, 'cost' => $due - $commission, 'commission' => $commission, 'invoices' => $invoices];
    }

    /**
     * Pay all open bills of one of the reseller's subscribers from the reseller balance.
     * The subscriber's bills are cleared at the full price; the reseller pays the wholesale price.
     */
    public function renew(Reseller $reseller, Subscriber $subscriber, ?User $by = null): Payment
    {
        if ($subscriber->reseller_id !== $reseller->id) {
            throw new InvalidArgumentException(__('This subscriber does not belong to the reseller.'));
        }

        if (! $reseller->isActive()) {
            throw new InvalidArgumentException(__('The reseller account is suspended.'));
        }

        return DB::transaction(function () use ($reseller, $subscriber, $by): Payment {
            $locked = Reseller::query()->whereKey($reseller->id)->lockForUpdate()->firstOrFail();
            $quote = $this->quote($locked, $subscriber);

            if ($quote['due'] <= 0) {
                throw new InvalidArgumentException(__('Nothing is due for :name.', ['name' => $subscriber->name]));
            }

            if ($quote['cost'] > $this->billing->paisa($locked->spendable())) {
                throw new InvalidArgumentException(__('Not enough balance. Renewing costs :cost but only :balance is available.', [
                    'cost' => bdt($this->billing->taka($quote['cost'])),
                    'balance' => bdt($locked->spendable()),
                ]));
            }

            $payment = $this->payments->receive($subscriber, [
                'amount' => $this->billing->taka($quote['due']),
                'method' => 'reseller',
                'note' => __('Paid from reseller balance (:code)', ['code' => $locked->code]),
            ], 'reseller', $by);

            $this->record($locked, 'renewal', -$quote['cost'], __('Renewal :code · :name (:receipt)', [
                'code' => $subscriber->code,
                'name' => $subscriber->name,
                'receipt' => $payment->receipt_no,
            ]), ['subscriber_id' => $subscriber->id, 'payment_id' => $payment->id, 'commission' => $quote['commission']]);

            $reseller->refresh();

            return $payment;
        });
    }

    /**
     * A fresh bill of a reseller subscriber: pay it from the balance at once when the reseller allows it.
     */
    public function autoRenew(Invoice $invoice): void
    {
        $subscriber = Subscriber::query()->find($invoice->subscriber_id);
        $reseller = $subscriber?->reseller_id ? Reseller::query()->find($subscriber->reseller_id) : null;

        if (! $subscriber || ! $reseller || ! $reseller->auto_renew || ! $reseller->isActive() || ! $invoice->isOpen()) {
            return;
        }

        if ($this->quote($reseller, $subscriber)['cost'] > $this->billing->paisa($reseller->spendable())) {
            return;
        }

        $this->renew($reseller, $subscriber, null);
    }

    /**
     * A reseller's subscriber paid the office directly: the reseller earns its commission.
     */
    public function creditCommission(Payment $payment): void
    {
        if ($payment->method === 'reseller') {
            return;
        }

        $subscriber = Subscriber::query()->withTrashed()->find($payment->subscriber_id);
        $reseller = $subscriber?->reseller_id ? Reseller::query()->find($subscriber->reseller_id) : null;
        $commission = $reseller ? (int) round($this->billing->paisa($payment->amount) * (float) $reseller->commission_rate / 100) : 0;

        if (! $subscriber || ! $reseller || $commission <= 0) {
            return;
        }

        $this->record($reseller, 'commission', $commission, __('Commission on :receipt · :code :name', [
            'receipt' => $payment->receipt_no,
            'code' => $subscriber->code,
            'name' => $subscriber->name,
        ]), ['subscriber_id' => $subscriber->id, 'payment_id' => $payment->id, 'commission' => $commission]);
    }

    /**
     * A payment was cancelled: give back a renewal cost, or take back a commission.
     */
    public function paymentVoided(Payment $payment): void
    {
        $lines = ResellerTransaction::query()->where('payment_id', $payment->id)->whereIn('type', ['renewal', 'commission'])->get();

        foreach ($lines as $line) {
            $reseller = Reseller::query()->withTrashed()->find($line->reseller_id);

            if (! $reseller) {
                continue;
            }

            $paisa = -$this->billing->paisa($line->amount);
            $type = $line->type === 'renewal' ? 'refund' : 'reversal';
            $description = $line->type === 'renewal'
                ? __('Refund: payment :receipt cancelled', ['receipt' => $payment->receipt_no])
                : __('Commission taken back: payment :receipt cancelled', ['receipt' => $payment->receipt_no]);

            $this->record($reseller, $type, $paisa, $description, ['subscriber_id' => $line->subscriber_id, 'payment_id' => $payment->id, 'commission' => $line->type === 'commission' ? -$this->billing->paisa($line->commission) : 0]);
        }
    }

    /**
     * Totals per type between two dates (inclusive), in taka.
     *
     * @return array{opening: float, closing: float, recharge: float, renewal: float, commission: float, refund: float, reversal: float, adjustment: float, earned: float}
     */
    public function summary(Reseller $reseller, Carbon $from, Carbon $to): array
    {
        $opening = ResellerTransaction::query()->where('reseller_id', $reseller->id)->where('created_at', '<', $from->copy()->startOfDay())
            ->orderByDesc('id')->value('balance_after');
        $closing = ResellerTransaction::query()->where('reseller_id', $reseller->id)->where('created_at', '<=', $to->copy()->endOfDay())
            ->orderByDesc('id')->value('balance_after');
        $rows = ResellerTransaction::query()->toBase()->where('reseller_id', $reseller->id)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('type')->selectRaw('type, sum(amount) as total, sum(commission) as commission')->get()->keyBy('type');

        $total = fn (string $type): float => (float) ($rows->get($type)->total ?? 0);

        return [
            'opening' => (float) ($opening ?? 0),
            'closing' => (float) ($closing ?? 0),
            'recharge' => $total('recharge'),
            'renewal' => $total('renewal'),
            'commission' => $total('commission'),
            'refund' => $total('refund'),
            'reversal' => $total('reversal'),
            'adjustment' => $total('adjustment'),
            'earned' => (float) $rows->sum(fn (object $row): float => (float) ($row->commission ?? 0)),
        ];
    }

    /**
     * Change the balance and write the statement line. Call inside a transaction.
     *
     * @param  array{method?: string|null, reference?: string|null, subscriber_id?: int|null, payment_id?: int|null, commission?: int}  $extra
     */
    private function record(Reseller $reseller, string $type, int $paisa, string $description, array $extra = []): ResellerTransaction
    {
        $locked = Reseller::query()->withTrashed()->whereKey($reseller->id)->lockForUpdate()->firstOrFail();
        $balance = $this->billing->paisa($locked->balance) + $paisa;
        $locked->forceFill(['balance' => $this->billing->taka($balance)])->save();
        $reseller->forceFill(['balance' => $locked->balance])->syncOriginalAttribute('balance');

        return ResellerTransaction::query()->create([
            'reseller_id' => $reseller->id,
            'type' => $type,
            'amount' => $this->billing->taka($paisa),
            'commission' => $this->billing->taka($extra['commission'] ?? 0),
            'balance_after' => $this->billing->taka($balance),
            'method' => $extra['method'] ?? null,
            'reference' => $extra['reference'] ?? null,
            'description' => $description,
            'subscriber_id' => $extra['subscriber_id'] ?? null,
            'payment_id' => $extra['payment_id'] ?? null,
            'user_id' => auth()->id(),
        ]);
    }
}
