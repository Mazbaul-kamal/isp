<?php

namespace App\Modules\Network\Services;

use App\Contracts\NetworkDriver;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Drivers\MikroTikDriver;
use App\Modules\Network\Drivers\RadiusDriver;
use App\Modules\Network\Drivers\RouterOs\ApiConnection;
use App\Modules\Network\Models\Router;

/**
 * Picks the driver for a router. In demo mode (Settings → Network) every router uses the fake driver,
 * so a demo never touches real equipment.
 */
class NetworkManager
{
    public function driver(Router $router): NetworkDriver
    {
        if ($this->demoMode()) {
            return new FakeDriver('router-'.$router->id, $router->identity ?: $router->name);
        }

        return match ($router->driver) {
            'radius' => new RadiusDriver('radius', $router->host),
            default => new MikroTikDriver(new ApiConnection(
                host: $router->host,
                port: $router->api_port,
                username: (string) $router->username,
                password: (string) $router->password,
                ssl: $router->api_ssl,
                timeout: (int) setting('network.api_timeout', 5),
            )),
        };
    }

    public function demoMode(): bool
    {
        return (bool) setting('network.demo_mode', false);
    }
}
