<?php

namespace App\Modules\Network\Drivers;

use App\Contracts\NetworkDriver;
use App\Modules\Network\Data\ActiveSession;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Data\RouterInfo;
use App\Modules\Network\Exceptions\NetworkException;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * FreeRADIUS (rlm_sql) driver: writes the standard radcheck / radusergroup tables and reads
 * radgroupreply (profiles) and radacct (online users). The NAS authenticates against FreeRADIUS.
 * Profiles are RADIUS groups; a disabled user gets "Auth-Type := Reject".
 *
 * Live disconnect needs CoA/Disconnect-Message, which FreeRADIUS sends itself: here the session
 * ends at the next re-authentication. disconnect() is a no-op for this reason.
 */
class RadiusDriver implements NetworkDriver
{
    public function __construct(private string $connection = 'radius', private string $nasName = '') {}

    public function info(): RouterInfo
    {
        return $this->guard(function (): RouterInfo {
            $db = $this->db();
            $users = $db->table('radcheck')->distinct()->count('username');

            return new RouterInfo(
                identity: $this->nasName ?: 'FreeRADIUS',
                version: 'FreeRADIUS (SQL) · '.$users.' users',
                board: $db->getDriverName(),
            );
        });
    }

    public function profiles(): array
    {
        return $this->guard(fn (): array => $this->db()->table('radgroupreply')->distinct()->orderBy('groupname')->pluck('groupname')->all());
    }

    public function ipPools(): array
    {
        return $this->guard(fn (): array => $this->db()->table('radgroupreply')
            ->where('attribute', 'Framed-Pool')->pluck('value', 'value')->all());
    }

    public function activeSessions(): array
    {
        return $this->guard(fn (): array => $this->db()->table('radacct')
            ->whereNull('acctstoptime')
            ->when($this->nasName, fn ($q) => $q->where('nasipaddress', $this->nasName))
            ->get()
            ->map(fn ($row): ActiveSession => new ActiveSession(
                username: (string) $row->username,
                address: (string) ($row->framedipaddress ?? ''),
                callerId: (string) ($row->callingstationid ?? ''),
                uptime: isset($row->acctsessiontime) ? gmdate('H:i:s', (int) $row->acctsessiontime) : '',
            ))->all());
    }

    public function accounts(string $service = 'pppoe'): array
    {
        return $this->guard(function () use ($service): array {
            $db = $this->db();
            $passwords = $db->table('radcheck')->where('attribute', 'Cleartext-Password')->pluck('value', 'username');
            $groups = $db->table('radusergroup')->pluck('groupname', 'username');
            $rejected = $db->table('radcheck')->where('attribute', 'Auth-Type')->where('value', 'Reject')->pluck('username')->flip();

            return $passwords->map(fn ($password, $username): NetworkAccount => new NetworkAccount(
                username: (string) $username,
                password: (string) $password,
                profile: (string) ($groups[$username] ?? ''),
                service: $service,
                disabled: $rejected->has($username),
            ))->values()->all();
        });
    }

    public function upsertAccount(NetworkAccount $account, ?string $previousUsername = null): void
    {
        $this->guard(function () use ($account, $previousUsername): void {
            $db = $this->db();
            $db->transaction(function () use ($db, $account, $previousUsername): void {
                if ($previousUsername && $previousUsername !== $account->username) {
                    $this->deleteUser($db, $previousUsername);
                }

                $db->table('radcheck')->updateOrInsert(
                    ['username' => $account->username, 'attribute' => 'Cleartext-Password'],
                    ['op' => ':=', 'value' => $account->password],
                );
                $db->table('radusergroup')->updateOrInsert(
                    ['username' => $account->username],
                    ['groupname' => $account->profile, 'priority' => 1],
                );

                $db->table('radreply')->where('username', $account->username)->where('attribute', 'Framed-IP-Address')->delete();

                if ($account->remoteAddress) {
                    $db->table('radreply')->insert(['username' => $account->username, 'attribute' => 'Framed-IP-Address', 'op' => ':=', 'value' => $account->remoteAddress]);
                }

                $this->setRejected($db, $account->username, $account->disabled);
            });
        });
    }

    public function removeAccount(string $username, string $service = 'pppoe'): void
    {
        $this->guard(fn () => $this->deleteUser($this->db(), $username));
    }

    public function enableAccount(NetworkAccount $account): void
    {
        $this->guard(function () use ($account): void {
            $db = $this->db();
            $this->setRejected($db, $account->username, false);
            $db->table('radusergroup')->updateOrInsert(['username' => $account->username], ['groupname' => $account->profile, 'priority' => 1]);
        });
    }

    public function disableAccount(NetworkAccount $account, ?string $expiredProfile = null): void
    {
        $this->guard(function () use ($account, $expiredProfile): void {
            $db = $this->db();

            if ($expiredProfile) {
                $db->table('radusergroup')->updateOrInsert(['username' => $account->username], ['groupname' => $expiredProfile, 'priority' => 1]);
            } else {
                $this->setRejected($db, $account->username, true);
            }
        });
    }

    public function disconnect(string $username, string $service = 'pppoe'): void {}

    private function setRejected(Connection $db, string $username, bool $rejected): void
    {
        $db->table('radcheck')->where('username', $username)->where('attribute', 'Auth-Type')->delete();

        if ($rejected) {
            $db->table('radcheck')->insert(['username' => $username, 'attribute' => 'Auth-Type', 'op' => ':=', 'value' => 'Reject']);
        }
    }

    private function deleteUser(Connection $db, string $username): void
    {
        foreach (['radcheck', 'radreply', 'radusergroup'] as $table) {
            $db->table($table)->where('username', $username)->delete();
        }
    }

    private function db(): Connection
    {
        return DB::connection($this->connection);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function guard(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            throw new NetworkException(__('RADIUS database: :error', ['error' => $e->getMessage()]), 0, $e);
        }
    }
}
