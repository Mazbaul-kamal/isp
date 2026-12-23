<?php

namespace App\Modules\Core\Sms;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * BulkSMSBD (bulksmsbd.net). Success response code is 202.
 */
class BulkSmsBdGateway implements SmsGateway
{
    public const DEFAULT_URL = 'https://bulksmsbd.net/api/smsapi';

    public function __construct(
        private string $apiKey,
        private string $senderId,
        private string $url = self::DEFAULT_URL,
    ) {}

    public function send(string $to, string $message): SmsResult
    {
        $url = $this->url ?: self::DEFAULT_URL;
        if ($url === 'http://bulksmsbd.net/api/smsapi') {
            $url = self::DEFAULT_URL;
        }

        try {
            $response = Http::withoutRedirecting()->timeout(15)->asForm()->post($url, [
                'api_key' => $this->apiKey,
                'senderid' => $this->senderId,
                'number' => '88'.$to,
                'message' => $message,
                'type' => 'text',
            ]);
        } catch (Throwable) {
            return new SmsResult(false, 'SMS provider connection failed.');
        }

        $code = (int) $response->json('response_code');

        return new SmsResult($response->successful() && $code === 202, 'HTTP '.$response->status().'; provider code '.$code);
    }

    public function name(): string
    {
        return 'bulksmsbd';
    }
}
