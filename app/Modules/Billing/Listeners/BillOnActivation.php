<?php

namespace App\Modules\Billing\Listeners;

use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Subscribers\Events\SubscriberStatusChanged;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Support\Carbon;

/**
 * When a line is turned on, bill the period that starts today unless a paid-up period still covers it.
 * A brand-new (or re-connected after termination) line always starts a new period today.
 */
class BillOnActivation
{
    public function __construct(private BillingService $billing, private ModuleRegistry $modules) {}

    public function handle(SubscriberStatusChanged $event): void
    {
        if ($event->to !== Subscriber::STATUS_ACTIVE || ! $this->modules->isEnabled('billing')) {
            return;
        }

        $today = Carbon::today();
        $fresh = in_array($event->from, [null, Subscriber::STATUS_PENDING, Subscriber::STATUS_TERMINATED], true);

        if ($fresh) {
            $this->billing->generate($event->subscriber, $today, $today);

            return;
        }

        $period = $this->billing->nextPeriod($event->subscriber, $today);

        if ($period !== null) {
            $start = $period['from']->lt($today) ? $today : $period['from'];
            $this->billing->generate($event->subscriber, $today, $start);
        }
    }
}
