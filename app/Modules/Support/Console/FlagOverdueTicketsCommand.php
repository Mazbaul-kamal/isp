<?php

namespace App\Modules\Support\Console;

use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Support\Services\TicketService;
use Illuminate\Console\Command;

class FlagOverdueTicketsCommand extends Command
{
    protected $signature = 'tickets:sla';

    protected $description = 'Mark tickets that passed their SLA and notify the assignee';

    public function handle(TicketService $tickets, ModuleRegistry $modules): int
    {
        if (! $modules->isEnabled('support')) {
            $this->info('Support module is switched off.');

            return self::SUCCESS;
        }

        $count = $tickets->flagOverdue();
        $this->info("{$count} ticket(s) flagged.");

        return self::SUCCESS;
    }
}
