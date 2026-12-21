<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Accounts\Models\Account;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\Models\Reseller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes a linked historical snapshot without dispatching live billing or router jobs. */
class SkyLinkHistorySeeder
{
    /**
     * @param  list<Zone>  $zones
     * @param  list<Router>  $routers
     * @param  list<Package>  $packages
     * @param  list<Reseller>  $resellers
     */
    public function populate(array $zones, array $routers, array $packages, array $resellers, User $collector): void
    {
        $month = today()->startOfMonth();
        $books = Account::query()->whereNotNull('method')->pluck('id', 'method');
        $first = ['রফিক', 'তানিয়া', 'সাবিনা', 'শাহীন', 'রুবেল', 'নাবিলা', 'সুমন', 'নাসরিন', 'আরিফ', 'সায়মা', 'মাহবুব', 'রুমানা', 'সাজিদ', 'নাদিয়া', 'হাসান', 'সালমা', 'কামাল'];
        $last = ['আহমেদ', 'রহমান', 'ইসলাম', 'চৌধুরী', 'খান', 'সরকার', 'আক্তার', 'হোসেন', 'তালুকদার', 'আলী', 'মিয়া', 'সিদ্দিকী', 'মণ্ডল'];
        for ($i = 1; $i <= 2500; $i++) {
            $zone = $zones[($i - 1) % count($zones)];
            $router = $routers[($i - 1) % count($routers)];
            $package = $packages[($i - 1) % count($packages)];
            $name = $first[$i % count($first)].' '.$last[intdiv($i, count($first)) % count($last)];
            $tenure = $i % 9 === 0 ? $i % 6 : 5;
            $start = $month->copy()->subMonths($tenure);
            $status = match (true) {
                $i % 83 === 0 => 'terminated', $i % 23 === 0 => 'suspended', $i % 11 === 0 => 'expired', default => 'active'
            };
            $code = sprintf('SKY%05d', $i);
            $id = DB::table('subscribers')->insertGetId(['code' => $code, 'name' => $name, 'name_bn' => $name, 'phone' => sprintf('01788%06d', $i),
                'address' => $zone->name_bn.', বগুড়া', 'zone_id' => $zone->id, 'router_id' => $router->id, 'package_id' => $package->id,
                'reseller_id' => $i % 5 === 0 ? $resellers[$i % 3]->id : null, 'connection_date' => $start, 'billing_day' => 1, 'expires_at' => $status === 'active' ? $month->copy()->endOfMonth() : today()->subDay(),
                'pppoe_username' => strtolower($code), 'pppoe_password' => Crypt::encryptString(Str::random(16)), 'sync_status' => 'synced', 'synced_at' => now(),
                'status' => $status, 'created_at' => $start, 'updated_at' => now()]);
            $balance = 0;
            $ledger = $items = $allocations = $entries = [];
            for ($offset = $tenure; $offset >= 0; $offset--) {
                $period = $month->copy()->subMonths($offset);
                $total = (int) $package->price;
                $paid = $status !== 'active' && $offset <= $i % 4 ? 0 : ($offset === 0 && $i % 17 === 0 ? intdiv($total, 2) : $total);
                $number = $code.'-'.$period->format('ym');
                $invoiceId = DB::table('invoices')->insertGetId(['number' => 'I-'.$number, 'subscriber_id' => $id, 'billing_month' => $period, 'period_from' => $period,
                    'period_to' => $period->copy()->endOfMonth(), 'due_date' => $period->copy()->addDays(5), 'subtotal' => $total, 'total' => $total, 'paid' => $paid, 'due' => $total - $paid,
                    'status' => $paid === $total ? 'paid' : ($paid ? 'partial' : 'unpaid'), 'created_at' => $period, 'updated_at' => $period]);
                $items[] = ['invoice_id' => $invoiceId, 'type' => 'package', 'description' => $package->name, 'amount' => $total, 'source_type' => Package::class, 'source_id' => $package->id, 'created_at' => $period, 'updated_at' => $period];
                $balance -= $total;
                $ledger[] = $this->ledger($id, 'debit', $total, $balance, Invoice::class, $invoiceId, $period, 'I-'.$number);
                if (! $paid) {
                    continue;
                }
                $date = $period->copy()->addDays($i % min(15, $offset === 0 ? now()->day : 15));
                $method = ['cash', 'cash', 'bkash', 'nagad', 'bank'][$i % 5];
                $paymentId = DB::table('payments')->insertGetId(['receipt_no' => 'R-'.$number, 'subscriber_id' => $id, 'amount' => $paid, 'method' => $method,
                    'trx_id' => $method === 'cash' ? null : 'T-'.$number, 'status' => 'verified', 'source' => $method === 'cash' ? 'collector' : 'counter',
                    'collected_at' => $date, 'verified_at' => $date, 'collected_by' => $method === 'cash' ? $collector->id : null, 'created_at' => $date, 'updated_at' => $date]);
                $allocations[] = ['payment_id' => $paymentId, 'invoice_id' => $invoiceId, 'amount' => $paid, 'created_at' => $date, 'updated_at' => $date];
                $balance += $paid;
                $ledger[] = $this->ledger($id, 'credit', $paid, $balance, Payment::class, $paymentId, $date, 'R-'.$number);
                $entries[] = ['account_id' => $books[$method], 'type' => 'income', 'category' => 'Subscriber collection', 'amount' => $paid, 'zone_id' => $zone->id,
                    'date' => $date, 'reference' => 'R-'.$number, 'source_type' => Payment::class, 'source_id' => $paymentId, 'created_at' => $date, 'updated_at' => $date];
            }
            DB::table('invoice_items')->insert($items);
            DB::table('subscriber_ledger')->insert($ledger);
            DB::table('payment_allocations')->insert($allocations);
            DB::table('transactions')->insert($entries);
            DB::table('subscribers')->where('id', $id)->update(['balance' => $balance]);
            if ($status !== 'active') {
                DB::table('subscriber_status_logs')->insert(['subscriber_id' => $id, 'from_status' => 'active', 'to_status' => $status, 'reason' => 'Demo service history', 'created_at' => today()]);
            }
            DB::table('network_sync_logs')->insert(['subscriber_id' => $id, 'router_id' => $router->id, 'action' => 'upsert', 'status' => 'success', 'attempts' => 1, 'created_at' => $start, 'updated_at' => $start]);
        }
    }

    /** Reconstruct reseller statements in the same order as their dated receipts. */
    public function resellerStatements(): void
    {
        foreach (Reseller::query()->whereIn('code', ['SKY-R1', 'SKY-R2', 'SKY-R3'])->get() as $reseller) {
            $payments = DB::table('payments')->join('subscribers', 'subscribers.id', '=', 'payments.subscriber_id')
                ->where('subscribers.reseller_id', $reseller->id)->where('payments.status', 'verified')
                ->orderBy('payments.collected_at')->orderBy('payments.id')
                ->get(['payments.id', 'payments.subscriber_id', 'payments.amount', 'payments.collected_at', 'payments.receipt_no']);

            $balancePaisa = 0;
            foreach ($payments->chunk(200) as $chunk) {
                $lines = [];
                foreach ($chunk as $payment) {
                    $commissionPaisa = (int) round((float) $payment->amount * (float) $reseller->commission_rate);
                    $balancePaisa += $commissionPaisa;
                    $lines[] = [
                        'reseller_id' => $reseller->id,
                        'subscriber_id' => $payment->subscriber_id,
                        'payment_id' => $payment->id,
                        'type' => 'commission',
                        'description' => $payment->receipt_no,
                        'amount' => $commissionPaisa / 100,
                        'commission' => $commissionPaisa / 100,
                        'balance_after' => $balancePaisa / 100,
                        'created_at' => $payment->collected_at,
                    ];
                }
                DB::table('reseller_transactions')->insert($lines);
            }
            $reseller->forceFill(['balance' => $balancePaisa / 100])->saveQuietly();
        }
    }

    /** @return array<string,mixed> */
    private function ledger(int $subscriberId, string $type, int $amount, int $balance, string $source, int $id, Carbon $date, string $reference): array
    {
        return ['subscriber_id' => $subscriberId, 'type' => $type, 'amount' => $amount, 'balance_after' => $balance, 'source_type' => $source, 'source_id' => $id, 'description' => $reference, 'created_at' => $date];
    }
}
