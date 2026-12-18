<?php

namespace App\Modules\Subscribers\Services;

use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Services\NetworkManager;
use App\Modules\Subscribers\Jobs\NetworkSyncJob;
use App\Modules\Subscribers\Models\NetworkSyncLog;
use App\Modules\Subscribers\Models\Subscriber;

/**
 * Keeps a subscriber's router account in step with Mkodex. Every change is written to
 * network_sync_logs and pushed by a queued, retried NetworkSyncJob.
 */
class SubscriberNetworkService
{
    /**
     * The account as it should look on the router right now.
     */
    public function account(Subscriber $subscriber): NetworkAccount
    {
        $package = $subscriber->package;
        $expiredProfile = $subscriber->router?->expired_profile;
        $useExpiredProfile = $subscriber->status === Subscriber::STATUS_EXPIRED && filled($expiredProfile);

        return new NetworkAccount(
            username: $subscriber->connection_type === 'static' ? ($subscriber->pppoe_username ?: (string) $subscriber->code) : (string) $subscriber->pppoe_username,
            password: (string) $subscriber->pppoe_password,
            profile: $useExpiredProfile ? (string) $expiredProfile : (string) $package?->router_profile,
            service: $subscriber->connection_type,
            remoteAddress: $subscriber->static_ip ?: null,
            rateLimit: $package?->rateLimit(),
            comment: trim($subscriber->code.' '.$subscriber->name),
            disabled: ! $subscriber->shouldBeOnline() && ! $useExpiredProfile,
        );
    }

    /**
     * Push the current state (create/update, enable or disable).
     *
     * @param  bool  $reconnect  Kick the live session so a new profile/speed applies at once.
     */
    public function push(Subscriber $subscriber, ?string $previousUsername = null, bool $reconnect = false): ?NetworkSyncLog
    {
        if (! $subscriber->hasNetworkAccount()) {
            return null;
        }

        return $this->queue($subscriber, $subscriber->router_id, 'upsert', array_filter([
            'username' => $this->account($subscriber)->username,
            'previous_username' => $previousUsername,
            'reconnect' => $reconnect ?: null,
        ]));
    }

    /**
     * Delete the account from a router (termination, or moving to another router).
     */
    public function remove(Subscriber $subscriber, ?int $routerId = null, ?string $username = null): ?NetworkSyncLog
    {
        $routerId ??= $subscriber->router_id;
        $username ??= $this->account($subscriber)->username;

        if ($routerId === null || $username === '') {
            return null;
        }

        return $this->queue($subscriber, $routerId, 'remove', ['username' => $username, 'service' => $subscriber->connection_type]);
    }

    public function disconnect(Subscriber $subscriber): ?NetworkSyncLog
    {
        if (! $subscriber->hasNetworkAccount()) {
            return null;
        }

        return $this->queue($subscriber, $subscriber->router_id, 'disconnect', ['username' => $this->account($subscriber)->username, 'service' => $subscriber->connection_type]);
    }

    /**
     * Run one logged action against its router. Called by NetworkSyncJob.
     */
    public function run(NetworkSyncLog $log): void
    {
        $router = $log->router;
        $subscriber = $log->subscriber;
        $payload = $log->payload ?? [];

        if (! $router instanceof Router) {
            throw new \RuntimeException(__('The router no longer exists.'));
        }

        $driver = app(NetworkManager::class)->driver($router);

        switch ($log->action) {
            case 'remove':
                $driver->removeAccount((string) $payload['username'], (string) ($payload['service'] ?? 'pppoe'));
                break;

            case 'disconnect':
                $driver->disconnect((string) $payload['username'], (string) ($payload['service'] ?? 'pppoe'));
                break;

            default:
                if (! $subscriber instanceof Subscriber) {
                    throw new \RuntimeException(__('The subscriber no longer exists.'));
                }

                $subscriber->loadMissing('package', 'router');
                $account = $this->account($subscriber);
                $driver->upsertAccount($account, $payload['previous_username'] ?? null);

                if ($account->service === 'static') {
                    $subscriber->shouldBeOnline() ? $driver->enableAccount($account) : $driver->disableAccount($account);
                } elseif (! $subscriber->shouldBeOnline() || ($payload['reconnect'] ?? false)) {
                    $driver->disconnect($account->username, $account->service);
                }
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function queue(Subscriber $subscriber, int $routerId, string $action, array $payload): NetworkSyncLog
    {
        $log = NetworkSyncLog::query()->create([
            'router_id' => $routerId,
            'subscriber_id' => $subscriber->id,
            'action' => $action,
            'payload' => $payload,
            'status' => 'pending',
            'user_id' => auth()->id(),
        ]);

        $subscriber->forceFill(['sync_status' => 'pending'])->saveQuietly();

        NetworkSyncJob::dispatch($log->id)->afterCommit();

        return $log;
    }
}
