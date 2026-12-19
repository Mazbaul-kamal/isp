<?php

namespace App\Modules\Billing\Gateways;

use App\Contracts\PaymentGateway;
use App\Modules\Billing\Models\Payment;
use App\Support\Format;

/**
 * Payments sent to the ISP's own bKash/Nagad/Rocket number or bank account, confirmed by staff.
 */
class ManualGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return __('Manual check');
    }

    public function checkoutUrl(Payment $payment, string $returnUrl): ?string
    {
        return null;
    }

    public function check(Payment $payment): GatewayCheck
    {
        $method = __(Payment::METHODS[$payment->method] ?? $payment->method);

        return GatewayCheck::manual(__('Open the :method merchant app or statement and find transaction :trx for :amount from :sender.', [
            'method' => $method,
            'trx' => (string) $payment->trx_id,
            'amount' => bdt($payment->amount),
            'sender' => $payment->sender_number ? Format::digits($payment->sender_number) : __('unknown number'),
        ]));
    }
}
