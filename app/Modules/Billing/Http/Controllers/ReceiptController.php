<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Support\Pdf\PdfService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Money receipt as A4 or 80mm thermal PDF.
 */
class ReceiptController extends Controller
{
    public function __invoke(Request $request, Payment $payment, PdfService $pdf, BillingService $billing): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->can('payments.view') || ($user->can('payments.collect') && $payment->collected_by === $user->id)), 403);
        abort_if(in_array($payment->status, [Payment::STATUS_REJECTED, Payment::STATUS_VOID], true) && ! $user->can('payments.view'), 404);

        $paper = $request->query('paper') === 'thermal' ? 'thermal' : 'A4';
        $payment->load(['subscriber.package', 'subscriber.zone', 'invoices', 'collector:id,name']);

        return $pdf->inline($paper === 'thermal' ? 'billing.receipts.thermal' : 'billing.receipts.a4', [
            'payment' => $payment,
            'title' => __('Money receipt').' '.$payment->receipt_no,
            'outstanding' => $payment->subscriber ? $billing->outstanding($payment->subscriber) / 100 : 0,
        ], $payment->receipt_no.'.pdf', paper: $paper);
    }
}
