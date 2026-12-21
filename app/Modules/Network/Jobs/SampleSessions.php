<?php

namespace App\Modules\Network\Jobs;

use App\Modules\Network\Models\Router;
use App\Modules\Network\Services\NetworkManager;
use App\Modules\Reports\Events\DashboardChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class SampleSessions implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 30;

    public function __construct(public int $routerId) {}

    public function handle(NetworkManager $network): void
    {
        $router = Router::query()->where('is_active', true)->find($this->routerId);
        if ($router) {
            Cache::put('router:sessions:'.$router->id, count($network->driver($router)->activeSessions()), now()->addMinutes(7));
            DashboardChanged::notify();
        }
    }
}
