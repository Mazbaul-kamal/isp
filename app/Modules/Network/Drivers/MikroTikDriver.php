<?php

namespace App\Modules\Network\Drivers;

use App\Contracts\NetworkDriver;
use App\Modules\Network\Data\ActiveSession;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Data\RouterInfo;
use App\Modules\Network\Drivers\RouterOs\RouterOsConnection;
use App\Modules\Network\Exceptions\NetworkException;

/**
 * MikroTik RouterOS.
 *  - PPPoE  → /ppp/secret, profiles /ppp/profile, live users /ppp/active
 *  - Hotspot → /ip/hotspot/user, profiles /ip/hotspot/user/profile
 *  - Static IP → /queue/simple for speed; blocking by address list MKODEX-BLOCKED
 *    (needs one firewall rule on the router, see docs).
 */
class MikroTikDriver implements NetworkDriver
{
    public const BLOCK_LIST = 'MKODEX-BLOCKED';

    public function __construct(private RouterOsConnection $api) {}

    public function info(): RouterInfo
    {
        $resource = $this->api->run('/system/resource/print')[0] ?? [];
        $identity = $this->api->run('/system/identity/print')[0]['name'] ?? '';

        return new RouterInfo(
            identity: $identity,
            version: $resource['version'] ?? '',
            board: $resource['board-name'] ?? '',
            uptime: $resource['uptime'] ?? '',
            cpuLoad: isset($resource['cpu-load']) ? (int) $resource['cpu-load'] : null,
            freeMemory: isset($resource['free-memory']) ? (int) $resource['free-memory'] : null,
            totalMemory: isset($resource['total-memory']) ? (int) $resource['total-memory'] : null,
        );
    }

    public function profiles(): array
    {
        $names = array_column($this->api->run('/ppp/profile/print'), 'name');

        try {
            $names = array_merge($names, array_column($this->api->run('/ip/hotspot/user/profile/print'), 'name'));
        } catch (NetworkException) {
            // Hotspot not set up on this router: PPP profiles only.
        }

        return array_values(array_unique(array_filter($names)));
    }

    public function ipPools(): array
    {
        $pools = [];

        foreach ($this->api->run('/ip/pool/print') as $row) {
            $pools[$row['name'] ?? ''] = $row['ranges'] ?? '';
        }

        unset($pools['']);

        return $pools;
    }

    public function activeSessions(): array
    {
        return array_map(fn (array $row): ActiveSession => new ActiveSession(
            username: $row['name'] ?? '',
            address: $row['address'] ?? '',
            callerId: $row['caller-id'] ?? '',
            uptime: $row['uptime'] ?? '',
            service: $row['service'] ?? 'pppoe',
        ), $this->api->run('/ppp/active/print'));
    }

    public function accounts(string $service = 'pppoe'): array
    {
        $path = $service === 'hotspot' ? '/ip/hotspot/user/print' : '/ppp/secret/print';

        return array_map(fn (array $row): NetworkAccount => new NetworkAccount(
            username: $row['name'] ?? '',
            password: $row['password'] ?? '',
            profile: $row['profile'] ?? '',
            service: $service,
            remoteAddress: ($row['remote-address'] ?? $row['address'] ?? '') ?: null,
            comment: $row['comment'] ?? '',
            disabled: ($row['disabled'] ?? 'false') === 'true',
        ), $this->api->run($path));
    }

    public function upsertAccount(NetworkAccount $account, ?string $previousUsername = null): void
    {
        if ($account->service === 'static') {
            $this->upsertQueue($account, $previousUsername);

            return;
        }

        $base = $this->basePath($account->service);
        $id = $this->findId($base, $previousUsername ?? $account->username)
            ?? ($previousUsername ? $this->findId($base, $account->username) : null);

        $attributes = [
            'name' => $account->username,
            'password' => $account->password,
            'profile' => $account->profile ?: 'default',
            'comment' => $account->comment,
            'disabled' => $account->disabled ? 'yes' : 'no',
        ];

        if ($account->service === 'pppoe') {
            $attributes['service'] = 'pppoe';

            if ($account->remoteAddress) {
                $attributes['remote-address'] = $account->remoteAddress;
            }
        }

        if ($id === null) {
            $this->api->run($base.'/add', $attributes);
        } else {
            $this->api->run($base.'/set', ['.id' => $id] + $attributes);
        }
    }

    public function removeAccount(string $username, string $service = 'pppoe'): void
    {
        if ($service === 'static') {
            if ($id = $this->findId('/queue/simple', $username)) {
                $this->api->run('/queue/simple/remove', ['.id' => $id]);
            }

            return;
        }

        $this->disconnect($username, $service);

        if ($id = $this->findId($this->basePath($service), $username)) {
            $this->api->run($this->basePath($service).'/remove', ['.id' => $id]);
        }
    }

    public function enableAccount(NetworkAccount $account): void
    {
        if ($account->service === 'static') {
            foreach ($this->api->run('/ip/firewall/address-list/print', [], ['list' => self::BLOCK_LIST, 'address' => (string) $account->remoteAddress]) as $row) {
                $this->api->run('/ip/firewall/address-list/remove', ['.id' => $row['.id']]);
            }

            return;
        }

        $base = $this->basePath($account->service);
        $id = $this->findId($base, $account->username);

        if ($id === null) {
            $this->upsertAccount($account);

            return;
        }

        $this->api->run($base.'/set', ['.id' => $id, 'disabled' => 'no', 'profile' => $account->profile ?: 'default']);
        $this->disconnect($account->username, $account->service);
    }

    public function disableAccount(NetworkAccount $account, ?string $expiredProfile = null): void
    {
        if ($account->service === 'static') {
            if ($account->remoteAddress && $this->api->run('/ip/firewall/address-list/print', [], ['list' => self::BLOCK_LIST, 'address' => $account->remoteAddress]) === []) {
                $this->api->run('/ip/firewall/address-list/add', ['list' => self::BLOCK_LIST, 'address' => $account->remoteAddress, 'comment' => $account->username]);
            }

            return;
        }

        $base = $this->basePath($account->service);
        $id = $this->findId($base, $account->username);

        if ($id !== null) {
            $this->api->run($base.'/set', $expiredProfile
                ? ['.id' => $id, 'profile' => $expiredProfile, 'disabled' => 'no']
                : ['.id' => $id, 'disabled' => 'yes']);
        }

        $this->disconnect($account->username, $account->service);
    }

    public function disconnect(string $username, string $service = 'pppoe'): void
    {
        $path = $service === 'hotspot' ? '/ip/hotspot/active' : '/ppp/active';
        $key = $service === 'hotspot' ? 'user' : 'name';

        foreach ($this->api->run($path.'/print', [], [$key => $username]) as $row) {
            $this->api->run($path.'/remove', ['.id' => $row['.id']]);
        }
    }

    private function upsertQueue(NetworkAccount $account, ?string $previousUsername): void
    {
        $id = $this->findId('/queue/simple', $previousUsername ?? $account->username);
        $attributes = [
            'name' => $account->username,
            'target' => (string) $account->remoteAddress,
            'max-limit' => $account->rateLimit ?: '0/0',
            'comment' => $account->comment,
        ];

        $id === null
            ? $this->api->run('/queue/simple/add', $attributes)
            : $this->api->run('/queue/simple/set', ['.id' => $id] + $attributes);
    }

    private function basePath(string $service): string
    {
        return $service === 'hotspot' ? '/ip/hotspot/user' : '/ppp/secret';
    }

    private function findId(string $base, string $name): ?string
    {
        return $this->api->run($base.'/print', [], ['name' => $name])[0]['.id'] ?? null;
    }
}
