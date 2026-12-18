<?php

namespace App\Modules\Subscribers\Console;

use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Console\Command;

class ResumeSuspendedCommand extends Command
{
    protected $signature = 'subscribers:resume-suspended';

    protected $description = 'Re-activate subscribers whose temporary suspension has ended';

    public function handle(SubscriberService $subscribers): int
    {
        $count = 0;

        Subscriber::query()
            ->where('status', Subscriber::STATUS_SUSPENDED)
            ->whereNotNull('suspended_until')
            ->whereDate('suspended_until', '<=', today())
            ->with(['package', 'router'])
            ->each(function (Subscriber $subscriber) use ($subscribers, &$count): void {
                $subscribers->changeStatus($subscriber, Subscriber::STATUS_ACTIVE, __('Temporary suspension ended'));
                $count++;
            });

        $this->info("Resumed {$count} subscribers.");

        return self::SUCCESS;
    }
}
