<?php

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\SmsLog;
use App\Modules\Core\Services\SettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('shows every settings section', function (string $group) {
    $this->actingAs(userWithRole())->get(route('settings.edit', $group))->assertOk();
})->with(['general', 'localization', 'modules', 'security', 'sms', 'billing']);

it('404s for an unknown settings section', function () {
    $this->actingAs(userWithRole())->get(route('settings.edit', 'nope'))->assertNotFound();
});

it('saves general settings with a logo', function () {
    Storage::fake('public');
    $admin = userWithRole();

    $this->actingAs($admin)->put(route('settings.update', 'general'), [
        'company_name' => 'Sky Link Broadband',
        'company_name_bn' => 'স্কাই লিংক ব্রডব্যান্ড',
        'phone' => '01711-000000',
        'logo_light' => UploadedFile::fake()->image('logo.png', 200, 60),
    ])->assertRedirect(route('settings.edit', 'general'));

    expect(setting('general.company_name'))->toBe('Sky Link Broadband')
        ->and(setting('general.phone'))->toBe('01711000000');
    Storage::disk('public')->assertExists(setting('general.logo_light'));

    $this->actingAs($admin)->get(route('dashboard'))->assertSee('Sky Link Broadband', false);
});

it('stores the SMS api key encrypted and keeps it when left blank', function () {
    $admin = userWithRole();

    $this->actingAs($admin)->put(route('settings.update', 'sms'), [
        'driver' => 'bulksmsbd', 'sender_id' => '8809617000000', 'api_key' => 'secret-key',
    ])->assertSessionHas('success');

    $raw = Setting::where('key', 'sms.api_key')->value('value');
    expect($raw)->not->toBe('secret-key')->and(setting('sms.api_key'))->toBe('secret-key');

    $this->actingAs($admin)->put(route('settings.update', 'sms'), ['driver' => 'bulksmsbd', 'sender_id' => '8809617000000', 'api_key' => '']);
    app(SettingsService::class)->flush();
    expect(setting('sms.api_key'))->toBe('secret-key');
});

it('sends a test SMS through BulkSMSBD and logs it', function () {
    Http::fake(['bulksmsbd.net/*' => Http::response(['response_code' => 202, 'success_message' => 'SMS Submitted Successfully'])]);
    $admin = userWithRole();
    app(SettingsService::class)->set(['sms.driver' => 'bulksmsbd', 'sms.sender_id' => 'SKYLINK', 'sms.api_key' => 'k']);

    $this->actingAs($admin)->post(route('settings.sms.test'), ['test_phone' => '01712345678', 'test_message' => 'পরীক্ষা'])
        ->assertSessionHas('success');

    Http::assertSent(fn ($request) => $request['number'] === '8801712345678' && $request['senderid'] === 'SKYLINK');
    expect(SmsLog::first())->status->toBe('sent')->gateway->toBe('bulksmsbd');
});

it('logs a failed SMS', function () {
    Http::fake(['bulksmsbd.net/*' => Http::response(['response_code' => 1007, 'error_message' => 'Balance Insufficient'])]);
    app(SettingsService::class)->set(['sms.driver' => 'bulksmsbd', 'sms.sender_id' => 'X', 'sms.api_key' => 'k']);

    $this->actingAs(userWithRole())->post(route('settings.sms.test'), ['test_phone' => '01712345678', 'test_message' => 'hi'])
        ->assertSessionHas('error');

    expect(SmsLog::first()->status)->toBe('failed');
});

it('validates billing rules', function () {
    $this->actingAs(userWithRole())->put(route('settings.update', 'billing'), [
        'cycle' => 'billing_day', 'fixed_day' => 31, 'grace_days' => 3, 'invoice_prefix' => 'INV', 'receipt_prefix' => 'RCP',
    ])->assertSessionHasErrors('fixed_day');
});

it('does not let a Manager change settings', function () {
    $manager = userWithRole('Manager');

    $this->actingAs($manager)->get(route('settings.edit'))->assertOk();
    $this->actingAs($manager)->put(route('settings.update', 'general'), ['company_name' => 'X'])->assertForbidden();
});
