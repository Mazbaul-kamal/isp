<?php

namespace App\Modules\Core\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * SSL Wireless ISMS (API v3). Sender ID is the "SID" of the account.
 */
class SslWirelessGateway implements SmsGateway
{
    public const DEFAULT_URL = 'https://smsplus.sslwireless.com/api/v3/send-sms';

    public function __construct(
        private string $apiToken,
        private string $sid,
        private string $url = self::DEFAULT_URL,
    ) {}

    public function send(string $to, string $message): SmsResult
    {
        try {
            $response = Http::withoutRedirecting()->timeout(15)->acceptJson()->post($this->url ?: self::DEFAULT_URL, [
                'api_token' => $this->apiToken,
                'sid' => $this->sid,
                'msisdn' => '88'.$to,
                'sms' => $message,
                'csms_id' => Str::upper(Str::random(20)),
            ]);
        } catch (Throwable) {
            return new SmsResult(false, 'SMS provider connection failed.');
        }

        return new SmsResult($response->successful() && $response->json('status') === 'SUCCESS', 'HTTP '.$response->status());
    }

    public function name(): string
    {
        return 'sslwireless';
    }
}
