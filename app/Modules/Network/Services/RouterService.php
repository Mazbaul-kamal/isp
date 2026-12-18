<?php

namespace App\Modules\Network\Services;

use App\Modules\Network\Data\RouterInfo;
use App\Modules\Network\Exceptions\NetworkException;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;

class RouterService
{
    public function __construct(private NetworkManager $network) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(Router $router, array $data): Router
    {
        // Blank password on edit keeps the saved one.
        foreach (['password', 'radius_secret'] as $secret) {
            if ($router->exists && blank($data[$secret] ?? null)) {
                unset($data[$secret]);
            }
        }

        $router->fill($data)->save();

        return $router;
    }

    /**
     * Connect, read identity/version, and store the result on the router.
     *
     * @throws NetworkException
     */
    public function check(Router $router): RouterInfo
    {
        try {
            $info = $this->network->driver($router)->info();
        } catch (NetworkException $e) {
            $router->forceFill(['status' => 'offline', 'last_error' => mb_substr($e->getMessage(), 0, 500)])->saveQuietly();

            throw $e;
        }

        $router->forceFill([
            'status' => 'online',
            'last_seen_at' => now(),
            'identity' => $info->identity,
            'version' => $info->version,
            'board' => $info->board,
            'last_error' => null,
        ])->saveQuietly();

        return $info;
    }

    /**
     * Copy the router's IP pools into Mkodex (new pools only).
     *
     * @throws NetworkException
     */
    public function importPools(Router $router): int
    {
        $created = 0;

        foreach ($this->network->driver($router)->ipPools() as $name => $ranges) {
            $first = explode(',', $ranges)[0];
            [$start, $end] = array_pad(explode('-', trim($first)), 2, null);

            if (! filter_var($start, FILTER_VALIDATE_IP)) {
                continue;
            }

            $pool = IpPool::query()->firstOrCreate(
                ['router_id' => $router->id, 'name' => $name],
                ['range_start' => $start, 'range_end' => filter_var($end, FILTER_VALIDATE_IP) ? $end : $start, 'type' => 'dynamic'],
            );

            $created += (int) $pool->wasRecentlyCreated;
        }

        return $created;
    }
}
