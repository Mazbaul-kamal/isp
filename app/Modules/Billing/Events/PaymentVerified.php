<?php

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired inside the payment transaction once the payment is verified and allocated.
 */
class PaymentVerified
{
    use Dispatchable;

    public function __construct(public Payment $payment) {}
}
