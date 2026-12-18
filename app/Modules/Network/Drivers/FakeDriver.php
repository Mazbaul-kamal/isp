<?php

namespace App\Modules\Network\Drivers;

use App\Contracts\NetworkDriver;
use App\Modules\Network\Data\ActiveSession;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Data\RouterInfo;
use Illuminate\Support\Facades\Cache;

/**
 * In-memory router for demo mode and tests. Accounts are kept in the cache per router,
 * so the demo behaves like a real router (create, disable, enable, online users).
 */
class FakeDriver implements NetworkDriver
{
    public const PROFILES = ['5Mbps', '10Mbps', '15Mbps', '20Mbps', '30Mbps', '50Mbps', '100Mbps', 'expired', 'default'];

    public function __construct(private string $key, private string $identity = 'Demo-Router') {}

    public function info(): RouterInfo
    {
        return new RouterInfo(
            identity: $this->identity,
            version: '7.16.2 (stable)',
            board: 'CCR2004-1G-12S+2XS',
            uptime: '23d4h12m',
            cpuLoad: 7 + (crc32($this->key) % 20),
            freeMemory: 2_800_000_000,
            totalMemory: 4_294_967_296,
        );
    }

    public function profiles(): array
    {
        return self::PROFILES;
    }

    public function ipPools(): array
    {
        return ['pppoe-pool' => '10.10.0.2-10.10.15.254', 'static-pool' => '103.110.0.2-103.110.0.62'];
    }

    public function activeSessions(): array
    {
        $sessions = [];
        $i = 0;

        foreach ($this->state() as $account) {
            $i++;
            if ($account['disabled'] || $account['profile'] === 'expired' || $i % 5 === 0) {
                continue; // about 80% of active customers online
            }

            $sessions[] = new ActiveSession(
                username: $account['username'],
                address: $account['remoteAddress'] ?: '10.10.'.intdiv($i, 250).'.'.($i % 250 + 2),
                callerId: sprintf('E8:65:D4:%02X:%02X:%02X', $i % 256, intdiv($i, 256) % 256, crc32($account['username']) % 256),
                uptime: ($i % 9 + 1).'d'.($i % 23).'h',
                service: $account['service'],
            );
        }

        return $sessions;
    }

    public function accounts(string $service = 'pppoe'): array
    {
        return array_values(array_map(
            fn (array $a): NetworkAccount => new NetworkAccount(...$a),
            array_filter($this->state(), fn (array $a): bool => $a['service'] === $service),
        ));
    }

    public function upsertAccount(NetworkAccount $account, ?string $previousUsername = null): void
    {
        $state = $this->state();

        if ($previousUsername !== null && $previousUsername !== $account->username) {
            unset($state[$previousUsername]);
        }

        $state[$account->username] = $this->toArray($account);
        $this->save($state);
    }

    public function removeAccount(string $username, string $service = 'pppoe'): void
    {
        $state = $this->state();
        unset($state[$username]);
        $this->save($state);
    }

    public function enableAccount(NetworkAccount $account): void
    {
        $state = $this->state();
        $state[$account->username] = array_merge($this->toArray($account), ['disabled' => false]);
        $this->save($state);
    }

    public function disableAccount(NetworkAccount $account, ?string $expiredProfile = null): void
    {
        $state = $this->state();
        $current = $state[$account->username] ?? $this->toArray($account);

        if ($expiredProfile) {
            $current['profile'] = $expiredProfile;
        } else {
            $current['disabled'] = true;
        }

        $state[$account->username] = $current;
        $this->save($state);
    }

    public function disconnect(string $username, string $service = 'pppoe'): void {}

    /**
     * Seed accounts (used by the demo seeder and "import from router" tests).
     *
     * @param  list<NetworkAccount>  $accounts
     */
    public function seed(array $accounts): void
    {
        $state = $this->state();

        foreach ($accounts as $account) {
            $state[$account->username] = $this->toArray($account);
        }

        $this->save($state);
    }

    public function account(string $username): ?NetworkAccount
    {
        $row = $this->state()[$username] ?? null;

        return $row ? new NetworkAccount(...$row) : null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function state(): array
    {
        return Cache::get('fake-router:'.$this->key, []);
    }

    /**
     * @param  array<string, array<string, mixed>>  $state
     */
    private function save(array $state): void
    {
        Cache::forever('fake-router:'.$this->key, $state);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(NetworkAccount $account): array
    {
        return [
            'username' => $account->username,
            'password' => $account->password,
            'profile' => $account->profile,
            'service' => $account->service,
            'remoteAddress' => $account->remoteAddress,
            'rateLimit' => $account->rateLimit,
            'comment' => $account->comment,
            'disabled' => $account->disabled,
        ];
    }
}
