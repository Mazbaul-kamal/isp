<?php

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired inside the void transaction. $wasVerified tells whether the money had been counted.
 */
class PaymentVoided
{
    use Dispatchable;

    public function __construct(public Payment $payment, public bool $wasVerified) {}
}
