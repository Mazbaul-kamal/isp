<?php

namespace App\Modules\Network\Console;

use App\Modules\Network\Exceptions\NetworkException;
use App\Modules\Network\Jobs\SampleSessions;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Services\RouterService;
use Illuminate\Console\Command;

class CheckRoutersCommand extends Command
{
    protected $signature = 'network:check-routers';

    protected $description = 'Connect to every active router and record whether it is online';

    public function handle(RouterService $routers): int
    {
        Router::query()->where('is_active', true)->each(function (Router $router) use ($routers): void {
            try {
                $info = $routers->check($router);
                SampleSessions::dispatch($router->id);
                $this->line("✓ {$router->name}: {$info->identity} {$info->version}");
            } catch (NetworkException $e) {
                $this->warn("✗ {$router->name}: {$e->getMessage()}");
            }
        });

        return self::SUCCESS;
    }
}
