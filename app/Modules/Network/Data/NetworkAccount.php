<?php

namespace App\Modules\Network\Data;

/**
 * A subscriber's account as the router sees it.
 * service: pppoe | hotspot | static. For static, $remoteAddress is the customer IP.
 */
final readonly class NetworkAccount
{
    public const SERVICES = ['pppoe', 'hotspot', 'static'];

    public function __construct(
        public string $username,
        public string $password = '',
        public string $profile = '',
        public string $service = 'pppoe',
        public ?string $remoteAddress = null,
        public ?string $rateLimit = null,
        public string $comment = '',
        public bool $disabled = false,
    ) {}
}
