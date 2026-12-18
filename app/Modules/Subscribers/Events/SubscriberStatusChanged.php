<?php

namespace App\Modules\Subscribers\Events;

use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired inside the status-change transaction, after the new status is saved.
 */
class SubscriberStatusChanged
{
    use Dispatchable;

    public function __construct(public Subscriber $subscriber, public ?string $from, public string $to) {}
}
