<?php

namespace App\Modules\Subscribers\Services;

use App\Modules\Network\Models\Package;
use App\Modules\Subscribers\Events\SubscriberStatusChanged;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Models\SubscriberPackageChange;
use App\Modules\Subscribers\Models\SubscriberShift;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SubscriberService
{
    /**
     * Allowed status changes: from => [to, ...]. "expired" is set by billing.
     */
    public const TRANSITIONS = [
        Subscriber::STATUS_PENDING => [Subscriber::STATUS_ACTIVE, Subscriber::STATUS_TERMINATED],
        Subscriber::STATUS_ACTIVE => [Subscriber::STATUS_SUSPENDED, Subscriber::STATUS_EXPIRED, Subscriber::STATUS_TERMINATED],
        Subscriber::STATUS_EXPIRED => [Subscriber::STATUS_ACTIVE, Subscriber::STATUS_SUSPENDED, Subscriber::STATUS_TERMINATED],
        Subscriber::STATUS_SUSPENDED => [Subscriber::STATUS_ACTIVE, Subscriber::STATUS_TERMINATED],
        Subscriber::STATUS_TERMINATED => [Subscriber::STATUS_ACTIVE],
    ];

    public function __construct(private SubscriberNetworkService $network) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|list<UploadedFile>|null>  $files
     */
    public function create(array $data, array $files = [], ?ConnectionRequest $request = null): Subscriber
    {
        return DB::transaction(function () use ($data, $files, $request): Subscriber {
            $activate = (bool) ($data['activate'] ?? false);
            unset($data['activate']);

            $subscriber = new Subscriber($this->prepare($data));
            $subscriber->forceFill(['status' => Subscriber::STATUS_PENDING, 'created_by' => auth()->id()]);
            $subscriber->save();
            $subscriber->forceFill(['code' => $this->code($subscriber)])->saveQuietly();

            $this->attachFiles($subscriber, $files);
            $this->logStatus($subscriber, null, Subscriber::STATUS_PENDING, $request ? __('From connection request :number', ['number' => $request->number]) : null);

            if ($request) {
                $request->forceFill(['subscriber_id' => $subscriber->id, 'stage' => 'done', 'completed_at' => now()])->save();
            }

            if ($activate) {
                $this->changeStatus($subscriber, Subscriber::STATUS_ACTIVE);
            }

            return $subscriber;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|list<UploadedFile>|null>  $files
     */
    public function update(Subscriber $subscriber, array $data, array $files = []): Subscriber
    {
        return DB::transaction(function () use ($subscriber, $data, $files): Subscriber {
            unset($data['activate']);
            $oldRouter = $subscriber->router_id;
            $oldUsername = $subscriber->hasNetworkAccount() ? $this->network->account($subscriber)->username : null;
            $hadAccount = $subscriber->hasNetworkAccount();

            if (blank($data['pppoe_password'] ?? null)) {
                unset($data['pppoe_password']);
            }

            $subscriber->fill($this->prepare($data, $subscriber));
            $networkChanged = $subscriber->isDirty(['router_id', 'package_id', 'connection_type', 'pppoe_username', 'pppoe_password', 'static_ip', 'name', 'code']);
            $packageChanged = $subscriber->isDirty('package_id');
            $subscriber->save();
            $this->attachFiles($subscriber, $files);

            if ($hadAccount && $oldRouter !== $subscriber->router_id) {
                $this->network->remove($subscriber, $oldRouter, $oldUsername);
                $this->network->push($subscriber);
            } elseif ($networkChanged) {
                $username = $subscriber->hasNetworkAccount() ? $this->network->account($subscriber)->username : null;
                $this->network->push($subscriber, $oldUsername !== $username ? $oldUsername : null, $packageChanged);
            }

            return $subscriber;
        });
    }

    /**
     * Activate, suspend, expire or terminate, and apply it on the router.
     */
    public function changeStatus(Subscriber $subscriber, string $to, ?string $reason = null, ?Carbon $until = null): void
    {
        $from = $subscriber->status;

        if ($from === $to) {
            return;
        }

        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new InvalidArgumentException(__('Cannot change status from :from to :to.', ['from' => __(Subscriber::STATUSES[$from] ?? $from), 'to' => __(Subscriber::STATUSES[$to] ?? $to)]));
        }

        DB::transaction(function () use ($subscriber, $from, $to, $reason, $until): void {
            $attributes = ['status' => $to, 'suspended_until' => $to === Subscriber::STATUS_SUSPENDED ? $until : null];

            if ($to === Subscriber::STATUS_ACTIVE) {
                $today = Carbon::today();
                $attributes['connection_date'] = $subscriber->connection_date ?? $today;
                $attributes['billing_day'] = $subscriber->billing_day ?? min(28, $attributes['connection_date']->day);

                $fresh = in_array($from, [Subscriber::STATUS_PENDING, Subscriber::STATUS_TERMINATED], true);

                if ($subscriber->expires_at === null || ($fresh && $subscriber->expires_at->lt($today))) {
                    $attributes['expires_at'] = $today->copy()->addDays($subscriber->package->validity_days ?? 30);
                }
            }

            $subscriber->forceFill($attributes)->save();
            $this->logStatus($subscriber, $from, $to, $reason);
            SubscriberStatusChanged::dispatch($subscriber, $from, $to);

            if ($to === Subscriber::STATUS_TERMINATED) {
                $this->network->remove($subscriber);
            } else {
                $this->network->push($subscriber);
            }
        });
    }

    /**
     * Upgrade or downgrade now. The price difference for the days left in the current
     * period is recorded and added to (or credited on) the next invoice.
     */
    public function changePackage(Subscriber $subscriber, Package $to, ?string $note = null): SubscriberPackageChange
    {
        return DB::transaction(function () use ($subscriber, $to, $note): SubscriberPackageChange {
            $from = $subscriber->package;
            $quote = $this->prorata($subscriber, $to);

            $change = SubscriberPackageChange::query()->create([
                'subscriber_id' => $subscriber->id,
                'from_package_id' => $from?->id,
                'to_package_id' => $to->id,
                'from_price' => $from->price ?? 0,
                'to_price' => $to->price,
                'days_remaining' => $quote['days'],
                'prorata_amount' => $quote['amount'],
                'note' => $note,
                'user_id' => auth()->id(),
            ]);

            $subscriber->forceFill(['package_id' => $to->id, 'connection_type' => $to->connection_type])->save();
            $subscriber->setRelation('package', $to);
            $this->network->push($subscriber, reconnect: true);

            return $change;
        });
    }

    /**
     * @return array{days: int, amount: float}
     */
    public function prorata(Subscriber $subscriber, Package $to): array
    {
        $from = $subscriber->package;
        $days = $subscriber->expires_at && $subscriber->status !== Subscriber::STATUS_PENDING
            ? max(0, (int) Carbon::today()->diffInDays($subscriber->expires_at, false))
            : 0;
        $validity = max(1, $from->validity_days ?? 30);
        $days = min($days, $validity);

        return ['days' => $days, 'amount' => round(((float) $to->price - (float) ($from->price ?? 0)) * $days / $validity, 2)];
    }

    /**
     * Move the connection to a new address (and optionally zone/box/router).
     *
     * @param  array<string, mixed>  $data
     */
    public function shift(Subscriber $subscriber, array $data): SubscriberShift
    {
        return DB::transaction(function () use ($subscriber, $data): SubscriberShift {
            $shift = SubscriberShift::query()->create([
                'subscriber_id' => $subscriber->id,
                'from_address' => $subscriber->address,
                'to_address' => $data['address'],
                'from_zone_id' => $subscriber->zone_id,
                'to_zone_id' => $data['zone_id'] ?? $subscriber->zone_id,
                'charge' => $data['charge'] ?? 0,
                'note' => $data['note'] ?? null,
                'user_id' => auth()->id(),
            ]);

            $this->update($subscriber, array_intersect_key($data, array_flip(['address', 'zone_id', 'network_node_id', 'port', 'router_id', 'upazila_id'])));

            return $shift;
        });
    }

    /**
     * Soft delete: only pending or terminated subscribers can be deleted.
     */
    public function delete(Subscriber $subscriber): void
    {
        if (! in_array($subscriber->status, [Subscriber::STATUS_PENDING, Subscriber::STATUS_TERMINATED], true)) {
            throw new InvalidArgumentException(__('Terminate the connection before deleting the subscriber.'));
        }

        $subscriber->delete();
    }

    public function suggestPassword(): string
    {
        return (string) random_int(100000, 999999);
    }

    public function code(Subscriber $subscriber): string
    {
        return (string) setting('subscribers.code_prefix', 'C').str_pad((string) $subscriber->id, 5, '0', STR_PAD_LEFT);
    }

    public function logStatus(Subscriber $subscriber, ?string $from, string $to, ?string $reason = null): void
    {
        $subscriber->statusLogs()->create(['from_status' => $from, 'to_status' => $to, 'reason' => $reason, 'user_id' => auth()->id()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data, ?Subscriber $subscriber = null): array
    {
        if (array_key_exists('package_id', $data) && $data['package_id']) {
            $package = Package::query()->withTrashed()->find($data['package_id']);
            $data['connection_type'] = $package->connection_type ?? 'pppoe';
        }

        if (array_key_exists('pppoe_password', $data) && blank($data['pppoe_password']) && ! $subscriber?->pppoe_password) {
            $data['pppoe_password'] = $this->suggestPassword();
        }

        if (array_key_exists('monthly_discount', $data) && $data['monthly_discount'] === null) {
            $data['monthly_discount'] = 0;
        }

        if (isset($data['onu_mac'])) {
            $data['onu_mac'] = strtoupper(str_replace('-', ':', (string) $data['onu_mac']));
        }

        if (isset($data['pppoe_username'])) {
            $data['pppoe_username'] = Str::lower(trim((string) $data['pppoe_username']));
        }

        return $data;
    }

    /**
     * @param  array<string, UploadedFile|list<UploadedFile>|null>  $files
     */
    private function attachFiles(Subscriber $subscriber, array $files): void
    {
        foreach ($files as $collection => $items) {
            foreach (array_filter(is_array($items) ? $items : [$items]) as $file) {
                $subscriber->addMedia($file)->toMediaCollection($collection);
            }
        }
    }
}
