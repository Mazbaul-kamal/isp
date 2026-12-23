<?php

namespace App\Modules\Mobile\Services;

use App\Modules\Mobile\Jobs\DeliverCustomerPush;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CustomerPush
{
    /** @param Builder<Subscriber> $audience */
    public static function notify(Builder $audience, string $event): void
    {
        if (! config('services.mobile_push.project')) {
            return;
        }
        DB::table('mobile_push_devices as d')->join('personal_access_tokens as t', 't.id', '=', 'd.session_id')
            ->where('t.tokenable_type', (new Subscriber)->getMorphClass())->whereIn('t.tokenable_id', $audience->select('subscribers.id'))
            ->where('t.expires_at', '>', now())->select('d.id')->chunkById(250, function ($devices) use ($event): void {
                foreach ($devices as $device) {
                    DeliverCustomerPush::dispatch($device->id, $event)->afterCommit();
                }
            }, 'd.id', 'id');
    }
}
