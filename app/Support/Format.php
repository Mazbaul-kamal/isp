<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Bangladeshi formatting: Indian digit grouping (১,২৩,৪৫৬), BDT (৳),
 * Bangla numerals and localized dates.
 */
class Format
{
    private const BANGLA_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    /**
     * Group digits the Indian way: 1234567.5 → "12,34,567.50".
     */
    public static function group(float|int|string $number, int $decimals = 0): string
    {
        $number = (float) $number;
        $negative = $number < 0;
        $fixed = number_format(abs($number), $decimals, '.', '');
        [$integer, $fraction] = array_pad(explode('.', $fixed), 2, null);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $rest = substr($integer, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $integer = $rest.','.$lastThree;
        }

        return ($negative ? '-' : '').$integer.($fraction !== null ? '.'.$fraction : '');
    }

    /**
     * Number for display: grouped and, when the locale is Bangla and the setting is on, in Bangla digits.
     */
    public static function number(float|int|string|null $number, int $decimals = 0): string
    {
        return self::digits(self::group($number ?? 0, $decimals));
    }

    /**
     * Money in BDT: "৳ ১২,৩৪৫" (decimals only when not a whole amount).
     */
    public static function money(float|int|string|null $amount, ?int $decimals = null): string
    {
        $amount = (float) ($amount ?? 0);
        $decimals ??= fmod($amount, 1.0) === 0.0 ? 0 : 2;

        return '৳ '.self::number($amount, $decimals);
    }

    /**
     * Swap ASCII digits for Bangla digits if the current locale wants them.
     */
    public static function digits(string|int|float|null $value): string
    {
        $value = (string) $value;

        if (! self::useBanglaDigits()) {
            return $value;
        }

        return strtr($value, array_combine(range(0, 9), self::BANGLA_DIGITS));
    }

    /**
     * Convert Bangla digits typed by a user back to ASCII.
     */
    public static function toAsciiDigits(string $value): string
    {
        return strtr($value, array_combine(self::BANGLA_DIGITS, array_map('strval', range(0, 9))));
    }

    public static function date(CarbonInterface|string|null $date, ?string $format = null): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        $format ??= (string) setting('localization.date_format', 'd M Y');

        return self::digits($date->copy()->locale(app()->getLocale())->translatedFormat($format));
    }

    public static function dateTime(CarbonInterface|string|null $date): string
    {
        return self::date($date, setting('localization.date_format', 'd M Y').', h:i A');
    }

    /**
     * Length of time between now and the date without "ago"/"from now", e.g. "3 hours".
     */
    public static function span(CarbonInterface $date): string
    {
        return self::digits($date->copy()->locale(app()->getLocale())->diffForHumans(now(), CarbonInterface::DIFF_ABSOLUTE, false, 2));
    }

    /**
     * Relative time ("৫ মিনিট আগে") with localized digits.
     */
    public static function ago(CarbonInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return self::digits($date->copy()->locale(app()->getLocale())->diffForHumans());
    }

    public static function useBanglaDigits(): bool
    {
        return app()->getLocale() === 'bn' && (bool) setting('localization.bangla_numerals', true);
    }
}
