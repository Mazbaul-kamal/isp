<?php

namespace App\Contracts;

use App\Modules\Billing\Gateways\GatewayCheck;
use App\Modules\Billing\Models\Payment;

/**
 * A way to confirm money received through bKash, Nagad, Rocket, a bank or a card gateway.
 * The manual gateway leaves the check to a person; SSLCommerz or bKash PGW plug in here later.
 */
interface PaymentGateway
{
    public function key(): string;

    public function label(): string;

    /**
     * Where to send the payer to pay online, or null when the gateway has no online checkout.
     */
    public function checkoutUrl(Payment $payment, string $returnUrl): ?string;

    /**
     * Ask the provider whether this payment's transaction is real and for the right amount.
     */
    public function check(Payment $payment): GatewayCheck;
}
