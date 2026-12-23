<?php

namespace App\Modules\Core\Sms;

use App\Contracts\SmsGateway;
use App\Modules\Core\Models\SmsLog;

/**
 * Builds the configured SMS gateway from Settings and logs every message sent.
 */
class SmsManager
{
    public const DRIVERS = [
        'log' => 'Log only (no SMS sent)',
        'bulksmsbd' => 'BulkSMSBD',
        'sslwireless' => 'SSL Wireless',
    ];

    public function gateway(): SmsGateway
    {
        $apiKey = (string) setting('sms.api_key');
        $senderId = (string) setting('sms.sender_id');
        $url = (string) setting('sms.api_url');

        return match (setting('sms.driver', 'log')) {
            'bulksmsbd' => new BulkSmsBdGateway($apiKey, $senderId, $url),
            'sslwireless' => new SslWirelessGateway($apiKey, $senderId, $url),
            default => new LogGateway,
        };
    }

    public function send(string $to, string $message, ?string $purpose = null, ?int $sentBy = null): SmsLog
    {
        $gateway = $this->gateway();
        $result = $gateway->send($to, $message);

        return SmsLog::query()->create([
            'to' => $to,
            'message' => $purpose === 'portal.otp' ? '[redacted]' : $message,
            'gateway' => $gateway->name(),
            'status' => $result->success ? 'sent' : 'failed',
            'purpose' => $purpose,
            'parts' => self::parts($message),
            'response' => mb_substr($result->response, 0, 2000),
            'sent_by' => $sentBy,
        ]);
    }

    /**
     * SMS parts: Unicode (Bangla) messages are 70 chars per part (67 when split), GSM 160 (153).
     */
    public static function parts(string $message): int
    {
        $length = mb_strlen($message);
        $unicode = preg_match('/[^\x00-\x7F]/', $message) === 1;
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return $length <= $single ? 1 : (int) ceil($length / $multi);
    }
}
