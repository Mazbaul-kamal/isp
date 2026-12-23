<?php

namespace App\Modules\Core\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

/**
 * Writes SMS to the application log instead of sending. Used in demo mode and before a provider is set up.
 */
class LogGateway implements SmsGateway
{
    public function send(string $to, string $message): SmsResult
    {
        Log::info('SMS processed by log-only transport.');

        return new SmsResult(true, 'Logged (no SMS provider configured)');
    }

    public function name(): string
    {
        return 'log';
    }
}
