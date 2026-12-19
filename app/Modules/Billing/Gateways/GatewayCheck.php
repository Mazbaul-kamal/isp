<?php

namespace App\Modules\Billing\Gateways;

/**
 * Result of asking a payment gateway about a transaction.
 */
final readonly class GatewayCheck
{
    public const CONFIRMED = 'confirmed';

    public const FAILED = 'failed';

    /** The gateway cannot check; a person must confirm it in the merchant app or bank statement. */
    public const MANUAL = 'manual';

    public function __construct(public string $result, public string $message) {}

    public static function manual(string $message): self
    {
        return new self(self::MANUAL, $message);
    }

    public function isConfirmed(): bool
    {
        return $this->result === self::CONFIRMED;
    }
}
