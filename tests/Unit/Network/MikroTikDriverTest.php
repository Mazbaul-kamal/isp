<?php

use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Drivers\MikroTikDriver;
use App\Modules\Network\Drivers\RouterOs\RouterOsConnection;
use App\Modules\Network\Exceptions\NetworkException;

/**
 * A RouterOS connection that records every command and answers "print" calls from a script.
 */
function routerOs(array $responses = []): RouterOsConnection
{
    return new class($responses) implements RouterOsConnection
    {
        /** @var list<array{0: string, 1: array<string, string>, 2: array<string, string>}> */
        public array $calls = [];

        public function __construct(private array $responses) {}

        public function run(string $path, array $attributes = [], array $where = []): array
        {
            $this->calls[] = [$path, $attributes, $where];
            $response = $this->responses[$path] ?? [];

            if ($response instanceof Throwable) {
                throw $response;
            }

            return is_callable($response) ? $response($where) : $response;
        }

        /** @return list<string> */
        public function writes(): array
        {
            return array_values(array_map(fn (array $c) => $c[0], array_filter($this->calls, fn (array $c) => ! str_ends_with($c[0], '/print'))));
        }
    };
}

it('reads router info', function () {
    $api = routerOs([
        '/system/resource/print' => [['version' => '7.16.2 (stable)', 'board-name' => 'CCR2004', 'uptime' => '3d', 'cpu-load' => '12', 'free-memory' => '1000', 'total-memory' => '4000']],
        '/system/identity/print' => [['name' => 'Sherpur-POP']],
    ]);

    $info = (new MikroTikDriver($api))->info();

    expect($info->identity)->toBe('Sherpur-POP')
        ->and($info->version)->toBe('7.16.2 (stable)')
        ->and($info->cpuLoad)->toBe(12)
        ->and($info->memoryUsedPercent())->toBe(75);
});

it('merges PPP and hotspot profiles and tolerates a router without hotspot', function () {
    $withHotspot = routerOs([
        '/ppp/profile/print' => [['name' => 'default'], ['name' => '10Mbps']],
        '/ip/hotspot/user/profile/print' => [['name' => 'default'], ['name' => 'hs-5M']],
    ]);
    expect((new MikroTikDriver($withHotspot))->profiles())->toBe(['default', '10Mbps', 'hs-5M']);

    $noHotspot = routerOs([
        '/ppp/profile/print' => [['name' => '20Mbps']],
        '/ip/hotspot/user/profile/print' => new NetworkException('no such command'),
    ]);
    expect((new MikroTikDriver($noHotspot))->profiles())->toBe(['20Mbps']);
});

it('adds a new PPPoE secret and updates an existing one', function () {
    $api = routerOs();
    $driver = new MikroTikDriver($api);

    $driver->upsertAccount(new NetworkAccount('rahim', 'pass1', '10Mbps', comment: 'SL-0001'));
    expect($api->calls[1][0])->toBe('/ppp/secret/add')
        ->and($api->calls[1][1])->toMatchArray(['name' => 'rahim', 'password' => 'pass1', 'profile' => '10Mbps', 'service' => 'pppoe', 'disabled' => 'no']);

    $api = routerOs(['/ppp/secret/print' => fn (array $where) => $where['name'] === 'rahim' ? [['.id' => '*1A']] : []]);
    (new MikroTikDriver($api))->upsertAccount(new NetworkAccount('rahim2', 'pass2', '20Mbps'), 'rahim');

    expect($api->writes())->toBe(['/ppp/secret/set'])
        ->and(end($api->calls)[1])->toMatchArray(['.id' => '*1A', 'name' => 'rahim2', 'profile' => '20Mbps']);
});

it('disables a subscriber, or moves them to the expired profile, and kicks the session', function () {
    $responses = [
        '/ppp/secret/print' => [['.id' => '*5']],
        '/ppp/active/print' => [['.id' => '*99']],
    ];

    $api = routerOs($responses);
    (new MikroTikDriver($api))->disableAccount(new NetworkAccount('karim', profile: '10Mbps'));
    expect($api->writes())->toBe(['/ppp/secret/set', '/ppp/active/remove'])
        ->and($api->calls[1][1])->toBe(['.id' => '*5', 'disabled' => 'yes']);

    $api = routerOs($responses);
    (new MikroTikDriver($api))->disableAccount(new NetworkAccount('karim', profile: '10Mbps'), 'expired');
    expect($api->calls[1][1])->toBe(['.id' => '*5', 'profile' => 'expired', 'disabled' => 'no']);
});

it('re-enables a subscriber with their package profile', function () {
    $api = routerOs(['/ppp/secret/print' => [['.id' => '*5']]]);
    (new MikroTikDriver($api))->enableAccount(new NetworkAccount('karim', profile: '20Mbps'));

    expect($api->calls[1])->toBe(['/ppp/secret/set', ['.id' => '*5', 'disabled' => 'no', 'profile' => '20Mbps'], []]);
});

it('blocks and unblocks static IP subscribers with the address list', function () {
    $account = new NetworkAccount('office-1', service: 'static', remoteAddress: '103.110.0.10', rateLimit: '20M/20M');

    $api = routerOs();
    (new MikroTikDriver($api))->disableAccount($account);
    expect($api->writes())->toBe(['/ip/firewall/address-list/add'])
        ->and(end($api->calls)[1])->toMatchArray(['list' => MikroTikDriver::BLOCK_LIST, 'address' => '103.110.0.10']);

    $api = routerOs(['/ip/firewall/address-list/print' => [['.id' => '*7']]]);
    (new MikroTikDriver($api))->enableAccount($account);
    expect($api->writes())->toBe(['/ip/firewall/address-list/remove']);

    $api = routerOs();
    (new MikroTikDriver($api))->upsertAccount($account);
    expect(end($api->calls))->toBe(['/queue/simple/add', ['name' => 'office-1', 'target' => '103.110.0.10', 'max-limit' => '20M/20M', 'comment' => ''], []]);
});

it('lists accounts and active sessions', function () {
    $api = routerOs([
        '/ppp/secret/print' => [['name' => 'rahim', 'password' => 'x', 'profile' => '10Mbps', 'disabled' => 'true', 'remote-address' => '10.0.0.5']],
        '/ppp/active/print' => [['name' => 'rahim', 'address' => '10.0.0.5', 'caller-id' => 'AA:BB', 'uptime' => '1h']],
    ]);
    $driver = new MikroTikDriver($api);

    $account = $driver->accounts()[0];
    expect($account->username)->toBe('rahim')->and($account->disabled)->toBeTrue()->and($account->remoteAddress)->toBe('10.0.0.5');
    expect($driver->activeSessions()[0]->callerId)->toBe('AA:BB');
});
