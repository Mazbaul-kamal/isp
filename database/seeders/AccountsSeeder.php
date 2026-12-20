<?php

namespace Database\Seeders;

use App\Modules\Accounts\Services\BookkeepingService;
use App\Modules\Billing\Models\Payment;
use App\Modules\Resellers\Models\ResellerTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccountsSeeder extends Seeder
{
    public function run(BookkeepingService $books): void
    {
        foreach (['Bandwidth', 'Salaries', 'Poles and fiber', 'Office expenses'] as $name) {
            DB::table('expense_categories')->insertOrIgnore(['name' => $name]);
        }

        Payment::query()->with('subscriber:id,zone_id')->whereIn('method', Payment::COUNTER_METHODS)
            ->where(function ($query) {
                $query->where('status', Payment::STATUS_VERIFIED)->orWhere(function ($void) {
                    $void->where('status', Payment::STATUS_VOID)->whereNotNull('voided_at')
                        ->whereIn('id', DB::table('subscriber_ledger')->select('source_id')->where('source_type', (new Payment)->getMorphClass())->where('type', 'credit'));
                });
            })->chunkById(200, function ($payments) use ($books): void {
                foreach ($payments as $payment) {
                    if ($payment->isVerified()) {
                        $books->receipt($payment);
                    } else {
                        $books->reverseReceipt($payment);
                    }
                }
            });
        ResellerTransaction::query()->where('type', 'recharge')->eachById(fn (ResellerTransaction $row) => $books->recharge($row));
    }
}
