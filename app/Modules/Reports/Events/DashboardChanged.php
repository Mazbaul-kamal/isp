<?php

namespace App\Modules\Reports\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class DashboardChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('office.dashboard');
    }

    public function broadcastAs(): string
    {
        return 'dashboard.changed';
    }

    /** @return array<string,never> */
    public function broadcastWith(): array
    {
        return [];
    }

    public static function notify(): void
    {
        if (config('broadcasting.default') === 'reverb') {
            self::dispatch();
        }
    }
}
