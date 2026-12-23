<?php

namespace App\Modules\Network\Drivers\RouterOs;

use App\Modules\Network\Exceptions\NetworkException;
use RouterOS\Client;
use RouterOS\Query;
use Throwable;

/**
 * RouterOS API over TCP (port 8728, or 8729 with SSL) using evilfreelancer/routeros-api-php.
 */
class ApiConnection implements RouterOsConnection
{
    private ?Client $client = null;

    public function __construct(
        private string $host,
        private int $port,
        private string $username,
        private string $password,
        private bool $ssl = false,
        private int $timeout = 5,
    ) {}

    public function run(string $path, array $attributes = [], array $where = []): array
    {
        try {
            $query = new Query($path);

            foreach ($attributes as $key => $value) {
                $query->equal($key, $value);
            }

            foreach ($where as $key => $value) {
                $query->where($key, $value);
            }

            $reply = $this->client()->query($query)->read();
        } catch (NetworkException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new NetworkException(__('Router :host: :error', ['host' => $this->host, 'error' => $e->getMessage()]), 0, $e);
        }

        if (isset($reply['after']['message'])) {
            throw new NetworkException(__('Router :host: :error', ['host' => $this->host, 'error' => $reply['after']['message']]));
        }

        $rows = array_values(array_filter($reply, fn ($row, $key) => is_int($key) && is_array($row), ARRAY_FILTER_USE_BOTH));

        foreach ($rows as $row) {
            if (isset($row['message']) && count($row) <= 2) {
                throw new NetworkException(__('Router :host: :error', ['host' => $this->host, 'error' => $row['message']]));
            }
        }

        return array_map(fn (array $row): array => array_map('strval', $row), $rows);
    }

    private function client(): Client
    {
        if ($this->client === null) {
            try {
                $tlsOptions = config('services.routeros.tls_options');
                $this->client = new Client([
                    'host' => $this->host,
                    'port' => $this->port,
                    'user' => $this->username,
                    'pass' => $this->password,
                    'ssl' => $this->ssl,
                    ...($this->ssl && is_array($tlsOptions) ? ['ssl_options' => $tlsOptions] : []),
                    'timeout' => $this->timeout,
                    'socket_timeout' => $this->timeout + 5,
                    'attempts' => 1,
                ]);
            } catch (Throwable $e) {
                throw new NetworkException(__('Could not connect to router :host: :error', ['host' => $this->host, 'error' => $e->getMessage()]), 0, $e);
            }
        }

        return $this->client;
    }
}
