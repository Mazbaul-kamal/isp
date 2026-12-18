<?php

namespace App\Contracts;

use App\Modules\Network\Data\ActiveSession;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Data\RouterInfo;
use App\Modules\Network\Exceptions\NetworkException;

/**
 * Talks to one NAS/router. Implementations: MikroTik RouterOS API, FreeRADIUS database, Fake (demo/tests).
 * Every method throws NetworkException when the router cannot be reached or refuses the change.
 */
interface NetworkDriver
{
    /**
     * @throws NetworkException
     */
    public function info(): RouterInfo;

    /**
     * PPP/hotspot profile names that packages can map to.
     *
     * @return list<string>
     *
     * @throws NetworkException
     */
    public function profiles(): array;

    /**
     * IP pools defined on the router: name => ranges ("10.0.0.2-10.0.0.254").
     *
     * @return array<string, string>
     *
     * @throws NetworkException
     */
    public function ipPools(): array;

    /**
     * Users online right now.
     *
     * @return list<ActiveSession>
     *
     * @throws NetworkException
     */
    public function activeSessions(): array;

    /**
     * Every account on the router (for importing existing customers).
     *
     * @return list<NetworkAccount>
     *
     * @throws NetworkException
     */
    public function accounts(string $service = 'pppoe'): array;

    /**
     * Create the account, or update it when the username already exists.
     *
     * @throws NetworkException
     */
    public function upsertAccount(NetworkAccount $account, ?string $previousUsername = null): void;

    /**
     * @throws NetworkException
     */
    public function removeAccount(string $username, string $service = 'pppoe'): void;

    /**
     * Restore service: enable the account and put it back on its package profile.
     *
     * @throws NetworkException
     */
    public function enableAccount(NetworkAccount $account): void;

    /**
     * Stop service: disable the account, or move it to the expired profile when one is given.
     *
     * @throws NetworkException
     */
    public function disableAccount(NetworkAccount $account, ?string $expiredProfile = null): void;

    /**
     * Drop the user's live session so a profile change takes effect at once.
     *
     * @throws NetworkException
     */
    public function disconnect(string $username, string $service = 'pppoe'): void;
}
