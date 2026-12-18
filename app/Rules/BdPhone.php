<?php

namespace App\Rules;

use App\Support\Format;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Bangladeshi mobile number: 01[3-9]XXXXXXXX (11 digits). Accepts +880/880 prefix and Bangla digits;
 * call BdPhone::normalize() before saving.
 */
class BdPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^01[3-9]\d{8}$/', self::normalize($value)) !== 1) {
            $fail(__('validation.bd_phone'));
        }
    }

    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', Format::toAsciiDigits($value)) ?? '';

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
