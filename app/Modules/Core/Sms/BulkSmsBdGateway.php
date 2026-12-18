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
    public const DEFAULT_URL = 'http://bulksmsbd.net/api/smsapi';

    public function __construct(
        private string $apiKey,
        private string $senderId,
        private string $url = self::DEFAULT_URL,
    ) {}

    public function send(string $to, string $message): SmsResult
    {
        try {
            $response = Http::timeout(15)->asForm()->post($this->url ?: self::DEFAULT_URL, [
                'api_key' => $this->apiKey,
                'senderid' => $this->senderId,
                'number' => '88'.$to,
                'message' => $message,
                'type' => 'text',
            ]);
        } catch (Throwable $e) {
            return new SmsResult(false, $e->getMessage());
        }

        $code = (int) $response->json('response_code');

        return new SmsResult($response->successful() && $code === 202, $response->body());
    }

    public function name(): string
    {
        return 'bulksmsbd';
    }
}
