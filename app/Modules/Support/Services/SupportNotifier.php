<?php

namespace App\Modules\Support\Services;

use App\Models\User;
use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Support\Models\Ticket;
use App\Support\Format;

/**
 * Support SMS (ticket received, technician assigned, resolved, outage) from the templates in Settings → Support.
 */
class SupportNotifier
{
    public function ticket(string $event, Ticket $ticket, ?User $technician = null): bool
    {
        $phone = $ticket->contactPhone();

        if (! $phone || ! setting("support.sms_{$event}", true)) {
            return false;
        }

        $message = $this->render((string) setting("support.sms_{$event}_template", ''), [
            'name' => $ticket->subscriber?->localName() ?? (string) $ticket->contact_name,
            'number' => (string) $ticket->number,
            'subject' => $ticket->subject,
            'technician' => (string) $technician?->name,
            'technician_phone' => (string) $technician?->phone,
        ]);

        return $this->send($phone, $message, 'support.'.$event);
    }

    /**
     * @param  array<string, string>  $values
     */
    public function outageMessage(string $event, array $values): string
    {
        return $this->render((string) setting("support.sms_outage_{$event}_template", ''), $values);
    }

    public function send(string $phone, string $message, string $purpose): bool
    {
        if (trim($message) === '') {
            return false;
        }

        SendSmsJob::dispatch($phone, $message, $purpose, auth()->id())->afterCommit();

        return true;
    }

    /**
     * @param  array<string, string>  $values
     */
    public function render(string $template, array $values): string
    {
        $values += [
            'company' => (string) (setting('general.company_name_bn') ?: setting('general.company_name')),
            'company_phone' => Format::digits((string) setting('general.phone', '')),
        ];

        return trim(strtr($template, collect($values)->mapWithKeys(fn (string $v, string $k): array => ['{'.$k.'}' => $v])->all()));
    }
}
