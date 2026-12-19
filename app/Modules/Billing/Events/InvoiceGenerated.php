<?php

namespace App\Modules\Billing\Events;

use App\Modules\Billing\Models\Invoice;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after a new invoice is saved, before the bill SMS goes out.
 * Listeners may pay it at once (for example from a reseller balance).
 */
class InvoiceGenerated
{
    use Dispatchable;

    public function __construct(public Invoice $invoice) {}
}
