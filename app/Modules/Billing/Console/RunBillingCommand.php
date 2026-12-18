<?php

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Services\ModuleRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RunBillingCommand extends Command
{
    protected $signature = 'billing:run {--date= : Run as if today were this date (Y-m-d)}';

    protected $description = 'Generate due invoices, send reminders and disconnect overdue subscribers';

    public function handle(BillingService $billing, ModuleRegistry $modules): int
    {
        if (! $modules->isEnabled('billing')) {
            $this->components->warn('Billing module is switched off.');

            return self::SUCCESS;
        }

        $date = $this->option('date') ? Carbon::parse((string) $this->option('date'))->startOfDay() : Carbon::today();
        $run = $billing->run('schedule', $date);

        $this->components->info(sprintf(
            '%d invoices (%s), %d reminders, %d disconnected.',
            $run->invoices_created, $run->amount, $run->reminders_sent, $run->disconnected,
        ));

        return self::SUCCESS;
    }
}
