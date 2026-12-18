<?php

namespace App\Modules\Core\Sms;

final readonly class SmsResult
{
    public function __construct(
        public bool $success,
        public string $response = '',
    ) {}
}
