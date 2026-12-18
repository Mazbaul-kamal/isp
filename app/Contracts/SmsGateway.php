<?php

namespace App\Contracts;

use App\Modules\Core\Sms\SmsResult;

/**
 * A Bangladeshi SMS provider. New providers implement this and are added to SmsManager::DRIVERS.
 */
interface SmsGateway
{
    /**
     * @param  string  $to  Bangladeshi mobile number, 01XXXXXXXXX
     */
    public function send(string $to, string $message): SmsResult;

    public function name(): string;
}
