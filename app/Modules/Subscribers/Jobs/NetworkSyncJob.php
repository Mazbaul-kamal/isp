<?php

namespace App\Modules\Subscribers\Jobs;

use App\Modules\Subscribers\Models\NetworkSyncLog;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberNetworkService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Applies one network_sync_logs row to its router. Failures are recorded on the log and
 * retried with growing delays; after the last try the log (and subscriber) are marked failed.
 */
class NetworkSyncJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> Seconds to wait before each retry. */
    public const BACKOFF = [30, 120, 600, 1800];

    public function __construct(public int $logId) {}

    public function handle(SubscriberNetworkService $network): void
    {
        $log = NetworkSyncLog::query()->with(['router', 'subscriber'])->find($this->logId);

        if ($log === null || $log->status === 'success') {
            return;
        }

        $log->increment('attempts');

        try {
            $network->run($log);
        } catch (Throwable $e) {
            $final = $this->attempts() >= $this->tries;
            $log->update(['status' => $final ? 'failed' : 'retrying', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            $this->markSubscriber($log->subscriber, $final ? 'failed' : 'pending');

            if (! $final) {
                $this->release(self::BACKOFF[$this->attempts() - 1] ?? 1800);
            }

            return;
        }

        $log->update(['status' => 'success', 'error' => null]);
        $this->markSubscriber($log->subscriber, 'synced');
    }

    private function markSubscriber(?Subscriber $subscriber, string $status): void
    {
        if ($subscriber === null) {
            return;
        }

        $pending = NetworkSyncLog::query()->where('subscriber_id', $subscriber->id)->whereIn('status', ['pending', 'retrying'])->exists();

        $subscriber->forceFill([
            'sync_status' => $status === 'synced' && $pending ? 'pending' : $status,
            'synced_at' => $status === 'synced' ? now() : $subscriber->synced_at,
        ])->saveQuietly();
    }
}
