<?php

use App\Modules\Core\Sms\SmsManager;
use App\Rules\BdPhone;
use App\Support\Format;

it('groups numbers the Indian way', function (float|int $n, int $d, string $expected) {
    expect(Format::group($n, $d))->toBe($expected);
})->with([
    [0, 0, '0'],
    [999, 0, '999'],
    [1000, 0, '1,000'],
    [123456, 0, '1,23,456'],
    [12345678, 0, '1,23,45,678'],
    [1234567.5, 2, '12,34,567.50'],
    [-25000, 0, '-25,000'],
]);

it('formats money in BDT with Bangla digits in Bangla', function () {
    app()->setLocale('bn');
    expect(bdt(123456))->toBe('৳ ১,২৩,৪৫৬')
        ->and(bdt(1500.5))->toBe('৳ ১,৫০০.৫০');

    app()->setLocale('en');
    expect(bdt(123456))->toBe('৳ 1,23,456');
});

it('normalizes and validates Bangladeshi mobile numbers', function (string $input, ?string $normalized, bool $valid) {
    expect(BdPhone::normalize($input))->toBe($normalized);

    $failed = false;
    (new BdPhone)->validate('phone', $input, function () use (&$failed) {
        $failed = true;
    });
    expect($failed)->toBe(! $valid);
})->with([
    ['01712345678', '01712345678', true],
    ['+8801712345678', '01712345678', true],
    ['8801712345678', '01712345678', true],
    ['০১৭১২৩৪৫৬৭৮', '01712345678', true],
    ['017-1234-5678', '01712345678', true],
    ['01212345678', '01212345678', false],
    ['0171234567', '0171234567', false],
]);

it('counts SMS parts for Bangla and English', function () {
    expect(SmsManager::parts(str_repeat('a', 160)))->toBe(1)
        ->and(SmsManager::parts(str_repeat('a', 161)))->toBe(2)
        ->and(SmsManager::parts(str_repeat('ক', 70)))->toBe(1)
        ->and(SmsManager::parts(str_repeat('ক', 71)))->toBe(2);
});
