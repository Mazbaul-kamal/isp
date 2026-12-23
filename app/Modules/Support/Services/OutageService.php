<?php

namespace App\Modules\Support\Services;

use App\Modules\Mobile\Services\CustomerPush;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Outage;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Zone outage notices. Optionally SMS every active subscriber in the affected zones (sub-zones included)
 * when the outage starts and when service is back.
 */
class OutageService
{
    public function __construct(private SupportNotifier $notifier) {}

    /**
     * @param  array{title: string, message: string, starts_at: string, expected_end_at?: string|null}  $data
     * @param  list<int>  $zoneIds
     */
    public function create(array $data, array $zoneIds, bool $sendSms): Outage
    {
        $outage = DB::transaction(function () use ($data, $zoneIds): Outage {
            $outage = new Outage($data);
            $outage->forceFill(['created_by' => auth()->id()])->save();
            $outage->zones()->sync($zoneIds);

            return $outage;
        });

        if (config('services.mobile_push.project')) {
            CustomerPush::notify(Subscriber::query()->where('status', 'active')->whereIn('zone_id', $this->zoneIds($outage)), 'outage');
        }
        if ($sendSms) {
            $sent = $this->broadcast($outage, 'start');
            $outage->forceFill(['sms_count' => $sent])->save();
        }

        return $outage;
    }

    public function resolve(Outage $outage, bool $sendSms): int
    {
        if (! $outage->isActive()) {
            throw new InvalidArgumentException(__('This outage is already over.'));
        }

        $outage->forceFill(['resolved_at' => now()])->save();

        if (! $sendSms) {
            return 0;
        }

        $sent = $this->broadcast($outage, 'end');
        $outage->forceFill(['sms_count' => $outage->sms_count + $sent])->save();

        return $sent;
    }

    /**
     * Active subscribers in the outage zones, as distinct phone numbers.
     *
     * @return list<string>
     */
    public function phones(Outage $outage): array
    {
        $zoneIds = $this->zoneIds($outage);

        return Subscriber::query()->where('status', Subscriber::STATUS_ACTIVE)->whereIn('zone_id', $zoneIds)
            ->whereNotNull('phone')->distinct()->pluck('phone')->all();
    }

    /**
     * @return list<int>
     */
    public function zoneIds(Outage $outage): array
    {
        return $outage->zones()->get()
            ->flatMap(fn (Zone $zone): array => [$zone->id, ...$zone->descendantIds()])
            ->unique()->values()->all();
    }

    private function broadcast(Outage $outage, string $event): int
    {
        $message = $this->notifier->outageMessage($event, [
            'title' => $outage->title,
            'message' => $outage->message,
            'zone' => $outage->zones()->get()->map(fn (Zone $z): string => $z->localName())->implode(', '),
            'until' => $outage->expected_end_at ? Format::dateTime($outage->expected_end_at) : __('as soon as possible'),
        ]);

        $count = 0;

        foreach ($this->phones($outage) as $phone) {
            if ($this->notifier->send($phone, $message, 'support.outage_'.$event)) {
                $count++;
            }
        }

        return $count;
    }
}
