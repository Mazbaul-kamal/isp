<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;

/**
 * Billing SMS (new bill, payment, reminder, disconnection) from the templates in Settings → Billing.
 */
class BillingNotifier
{
    public function invoice(Invoice $invoice): bool
    {
        return $this->send('invoice', $invoice->subscriber, [
            'amount' => bdt($invoice->due),
            'due' => bdt($invoice->due),
            'due_date' => Format::date($invoice->due_date),
            'month' => $invoice->billing_month->locale(app()->getLocale())->translatedFormat('F Y'),
        ]);
    }

    public function reminder(Invoice $invoice): bool
    {
        return $this->send('reminder', $invoice->subscriber, [
            'amount' => bdt($invoice->due),
            'due' => bdt($invoice->due),
            'due_date' => Format::date($invoice->due_date),
            'month' => $invoice->billing_month->locale(app()->getLocale())->translatedFormat('F Y'),
        ]);
    }

    public function payment(Payment $payment, int $outstandingPaisa): bool
    {
        return $this->send('payment', $payment->subscriber, [
            'amount' => bdt($payment->amount),
            'receipt' => (string) $payment->receipt_no,
            'due' => bdt($outstandingPaisa / 100),
        ]);
    }

    public function disconnected(Subscriber $subscriber, int $outstandingPaisa): bool
    {
        return $this->send('disconnect', $subscriber, ['amount' => bdt($outstandingPaisa / 100), 'due' => bdt($outstandingPaisa / 100)]);
    }

    /**
     * @param  array<string, string>  $values
     */
    public function render(string $template, Subscriber $subscriber, array $values): string
    {
        $values += [
            'name' => $subscriber->localName(),
            'code' => (string) $subscriber->code,
            'company' => (string) (setting('general.company_name_bn') ?: setting('general.company_name')),
            'amount' => '', 'due' => '', 'due_date' => '', 'month' => '', 'receipt' => '',
        ];

        return strtr($template, collect($values)->mapWithKeys(fn (string $v, string $k): array => ['{'.$k.'}' => $v])->all());
    }

    /**
     * @param  array<string, string>  $values
     */
    private function send(string $event, ?Subscriber $subscriber, array $values): bool
    {
        if (! $subscriber || ! $subscriber->phone || ! setting("billing.sms_{$event}", true)) {
            return false;
        }

        $message = $this->render((string) setting("billing.sms_{$event}_template", ''), $subscriber, $values);

        if (trim($message) === '') {
            return false;
        }

        SendSmsJob::dispatch($subscriber->phone, $message, 'billing.'.$event, auth()->id())->afterCommit();

        return true;
    }
}
