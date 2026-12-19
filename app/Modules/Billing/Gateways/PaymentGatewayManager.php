<?php

namespace App\Modules\Billing\Gateways;

use App\Contracts\PaymentGateway;
use InvalidArgumentException;

/**
 * Resolves the gateway a payment was made through. Only the manual gateway ships now.
 */
class PaymentGatewayManager
{
    /** @var array<string, class-string<PaymentGateway>> */
    public const GATEWAYS = [
        'manual' => ManualGateway::class,
    ];

    public function gateway(string $key = 'manual'): PaymentGateway
    {
        $class = self::GATEWAYS[$key] ?? throw new InvalidArgumentException("Unknown payment gateway [{$key}].");

        return app($class);
    }
}
