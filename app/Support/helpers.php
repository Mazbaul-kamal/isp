<?php

use App\Modules\Core\Services\SettingsService;
use App\Support\Format;

if (! function_exists('setting')) {
    /**
     * Read a setting (Settings → saved value, else config/settings.php default).
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('bdt')) {
    /**
     * Format an amount as Bangladeshi Taka: ৳ ১,২৩,৪৫৬.
     */
    function bdt(float|int|string|null $amount, ?int $decimals = null): string
    {
        return Format::money($amount, $decimals);
    }
}

if (! function_exists('num')) {
    /**
     * Format a number with Indian grouping and (in Bangla) Bangla digits.
     */
    function num(float|int|string|null $number, int $decimals = 0): string
    {
        return Format::number($number, $decimals);
    }
}

if (! function_exists('bi')) {
    /**
     * Bilingual label: "গ্রাহক বিল · Customer Billing" in Bangla, plain English otherwise.
     */
    function bi(string $english): string
    {
        $translated = __($english);

        if (app()->getLocale() !== 'bn' || $translated === $english || ! setting('localization.show_english_alongside', true)) {
            return $translated;
        }

        return $translated.' · '.$english;
    }
}
