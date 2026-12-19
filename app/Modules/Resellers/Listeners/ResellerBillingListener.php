<?php

namespace App\Modules\Resellers\Listeners;

use App\Modules\Billing\Events\InvoiceGenerated;
use App\Modules\Billing\Events\PaymentVerified;
use App\Modules\Billing\Events\PaymentVoided;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Resellers\Services\ResellerService;

/**
 * Keeps reseller balances in step with billing: auto-renewal of new bills,
 * commission on direct payments, and refunds/reversals when a payment is cancelled.
 */
class ResellerBillingListener
{
    public function __construct(private ResellerService $resellers, private ModuleRegistry $modules) {}

    public function invoiceGenerated(InvoiceGenerated $event): void
    {
        if ($this->modules->isEnabled('resellers')) {
            $this->resellers->autoRenew($event->invoice);
        }
    }

    public function paymentVerified(PaymentVerified $event): void
    {
        if ($this->modules->isEnabled('resellers')) {
            $this->resellers->creditCommission($event->payment);
        }
    }

    public function paymentVoided(PaymentVoided $event): void
    {
        // Balances must be put right even if the module was switched off since.
        if ($event->wasVerified) {
            $this->resellers->paymentVoided($event->payment);
        }
    }
}
