<?php

namespace App\Modules\Network\Data;

final readonly class ActiveSession
{
    public function __construct(
        public string $username,
        public string $address = '',
        public string $callerId = '',
        public string $uptime = '',
        public string $service = 'pppoe',
    ) {}
}
