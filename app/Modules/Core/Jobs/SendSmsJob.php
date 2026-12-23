<?php

namespace App\Modules\Core\Jobs;

use App\Modules\Core\Sms\SmsManager;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends one SMS in the background through the configured gateway.
 */
class SendSmsJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public string $to, public string $message, public ?string $purpose = null, public ?int $sentBy = null) {}

    public function handle(SmsManager $sms): void
    {
        $sms->send($this->to, $this->message, $this->purpose, $this->sentBy);
    }
}
