<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Portal\Http\Requests\PortalPaymentRequest;
use App\Modules\Portal\Notifications\PortalRequestReceived;
use App\Support\Format;
use App\Support\Pdf\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bills, receipts and "I paid with bKash/Nagad" submissions for the signed-in customer.
 */
class PortalBillingController extends PortalBaseController
{
    /**
     * Wallets the ISP takes money on: those with a number in Settings → Self-care portal.
     *
     * @return array<string, array{label: string, number: string}>
     */
    public static function wallets(): array
    {
        $wallets = [];

        foreach (['bkash', 'nagad', 'rocket'] as $method) {
            $number = trim((string) setting("portal.{$method}_number", ''));

            if ($number !== '') {
                $wallets[$method] = ['label' => Payment::METHODS[$method], 'number' => $number];
            }
        }

        return $wallets;
    }

    public function invoices(): View
    {
        $subscriber = $this->subscriber();

        return view('portal.invoices', [
            'invoices' => $subscriber->invoices()->where('status', '!=', Invoice::STATUS_VOID)->latest('period_from')->latest('id')->paginate(12),
        ]);
    }

    public function invoice(Invoice $invoice): View
    {
        $this->authorizeInvoice($invoice);
        $invoice->load(['items', 'payments']);

        return view('portal.invoice', ['invoice' => $invoice]);
    }

    public function invoicePdf(Invoice $invoice, PdfService $pdf): Response
    {
        $this->authorizeInvoice($invoice);
        $invoice->load(['subscriber.package', 'subscriber.zone', 'items', 'payments']);

        return $pdf->inline('billing.invoices.pdf', [
            'invoice' => $invoice,
            'title' => __('Invoice').' '.$invoice->number,
            'previousDue' => (float) Invoice::query()->where('subscriber_id', $invoice->subscriber_id)->open()->whereKeyNot($invoice->id)->where('period_from', '<', $invoice->period_from)->sum('due'),
        ], $invoice->number.'.pdf');
    }

    public function payments(): View
    {
        return view('portal.payments', [
            'payments' => $this->subscriber()->payments()->where('status', '!=', Payment::STATUS_VOID)->latest('id')->paginate(15),
        ]);
    }

    public function payForm(BillingService $billing): View
    {
        $subscriber = $this->subscriber();

        return view('portal.pay', [
            'wallets' => self::wallets(),
            'outstanding' => $billing->outstanding($subscriber) / 100,
            'monthly' => (float) ($subscriber->package->price ?? 0) - (float) $subscriber->monthly_discount,
        ]);
    }

    public function pay(PortalPaymentRequest $request, PaymentService $payments): RedirectResponse
    {
        $subscriber = $this->subscriber();
        $data = $request->validated();

        try {
            $payment = $payments->receive($subscriber, [
                'amount' => $data['amount'],
                'method' => $data['method'],
                'trx_id' => $data['trx_id'],
                'sender_number' => $data['sender_number'],
                'note' => __('Submitted from the self-care portal'),
            ], 'portal');
        } catch (InvalidArgumentException $e) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', $e->getMessage());
        }

        Notification::send(User::permission('payments.verify')->active()->get(), new PortalRequestReceived(
            __('Payment to verify: :amount', ['amount' => Format::money($payment->amount)]),
            $subscriber->code.' '.$subscriber->name.' · '.Payment::METHODS[$payment->method].' '.$payment->trx_id,
            route('payments.verification'),
            'phone',
        ));

        return redirect()->route('portal.payments')->with('success', __('Thank you. We will check transaction :trx and confirm by SMS.', ['trx' => $payment->trx_id]));
    }

    private function authorizeInvoice(Invoice $invoice): void
    {
        abort_unless($invoice->subscriber_id === $this->subscriber()->id && $invoice->status !== Invoice::STATUS_VOID, 404);
    }
}
