<?php

namespace App\Modules\Network\Drivers\RouterOs;

use App\Modules\Network\Exceptions\NetworkException;

/**
 * One RouterOS API command. $attributes become "=key=value" words, $where become "?key=value" filters.
 * Returns the parsed reply rows.
 */
interface RouterOsConnection
{
    /**
     * @param  array<string, string>  $attributes
     * @param  array<string, string>  $where
     * @return list<array<string, string>>
     *
     * @throws NetworkException
     */
    public function run(string $path, array $attributes = [], array $where = []): array;
}
