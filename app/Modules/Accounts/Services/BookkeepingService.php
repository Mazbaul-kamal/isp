<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Models\AccountTransaction;
use App\Modules\Billing\Events\PaymentVerified;
use App\Modules\Billing\Events\PaymentVoided;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Modules\Subscribers\Models\SubscriberShift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class BookkeepingService
{
    public function __construct(private BillingService $billing) {}

    /** @param array{type: string, request_key: string, account_id: int|string, date: string, amount: string|float|int, category?: string, zone_id?: int|string|null, reference?: string|null, destination_id?: int|string} $data */
    public function enter(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $type = $data['type'];
            $amount = $this->billing->paisa($data['amount']);
            $entry = AccountTransaction::query()->createOrFirst(['request_key' => $data['request_key']], [
                'account_id' => $data['account_id'],
                'date' => $data['date'],
                'type' => $type,
                'category' => $type === 'transfer' ? 'Transfer out' : $data['category'],
                'zone_id' => $type === 'transfer' ? null : ($data['zone_id'] ?? null),
                'amount' => $this->billing->taka($type === 'income' ? $amount : -$amount),
                'reference' => $data['reference'] ?? null,
                'created_by' => auth()->id(),
            ]);
            if (! $entry->wasRecentlyCreated) {
                return;
            }
            if ($type === 'expense') {
                DB::table('expense_categories')->insertOrIgnore(['name' => $data['category']]);
            }
            if ($type === 'transfer') {
                $this->postSource($entry, (int) $data['destination_id'], 'transfer', 'Transfer in', $this->billing->taka($amount), $data['date'], null, $entry->reference, auth()->id());
            }
        }, 3);
    }

    public function verified(PaymentVerified $event): void
    {
        $this->receipt($event->payment);
    }

    public function voided(PaymentVoided $event): void
    {
        if ($event->wasVerified) {
            $this->reverseReceipt($event->payment);
        }
    }

    public function receipt(Payment $payment): ?AccountTransaction
    {
        if ($payment->method === 'reseller') {
            return null;
        }

        $collectedAt = $payment->collected_at ?? $payment->created_at;
        $nextShift = SubscriberShift::query()->where('subscriber_id', $payment->subscriber_id)
            ->where('created_at', '>', $collectedAt)->oldest()->orderBy('id')->first(['from_zone_id']);
        $zoneId = $nextShift ? $nextShift->from_zone_id : $payment->subscriber?->zone_id;

        return $this->postSource($payment, $this->methodAccount($payment->method), 'income', 'Subscriber collection',
            $payment->amount, $collectedAt->toDateString(), $zoneId, $payment->receipt_no, $payment->collected_by);
    }

    public function reverseReceipt(Payment $payment): void
    {
        $original = $this->receipt($payment);
        if ($original !== null) {
            $this->postSource($payment, $original->account_id, 'income', 'Collection reversal',
                $this->billing->taka(-$this->billing->paisa($original->amount)), $payment->voided_at->toDateString(),
                $original->zone_id, $original->reference, auth()->id());
        }
    }

    public function recharge(ResellerTransaction $recharge): void
    {
        if ($recharge->type === 'recharge') {
            $this->postSource($recharge, $this->methodAccount((string) $recharge->method), 'income', 'Reseller recharge',
                $recharge->amount, $recharge->created_at->toDateString(), null, $recharge->reference, $recharge->user_id);
        }
    }

    private function methodAccount(string $method): int
    {
        return Account::query()->where('method', $method)->firstOrFail()->id;
    }

    public function postSource(Model $source, int $accountId, string $type, string $category, string $amount, string $date, ?int $zoneId, ?string $reference, ?int $userId): AccountTransaction
    {
        return AccountTransaction::query()->firstOrCreate([
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
            'category' => $category,
        ], [
            'account_id' => $accountId,
            'type' => $type,
            'amount' => $amount,
            'date' => $date,
            'zone_id' => $zoneId,
            'reference' => $reference,
            'created_by' => $userId,
        ]);
    }
}
