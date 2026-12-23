<?php

namespace Tests\Feature;

use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Core\Sms\LogGateway;
use App\Modules\Core\Sms\SmsManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityControlsTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_delivery_keeps_body_out_of_logs_and_uses_https(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://bulksmsbd.net/*' => Http::response(['response_code' => 202, 'echo' => 'sample private content'])]);
        app(SettingsService::class)->set(['sms.driver' => 'bulksmsbd']);
        $log = app(SmsManager::class)->send('01700000000', 'sample private content', 'portal.otp');
        Http::assertSent(fn ($request) => $request['message'] === 'sample private content');
        $this->assertSame('sent', $log->status);
        $this->assertSame('[redacted]', $log->message);
        $this->assertSame('HTTP 200; provider code 202', $log->response);

        Log::spy();
        (new LogGateway)->send('01700000000', 'sample private content');
        Log::shouldHaveReceived('info')->once()->with('SMS processed by log-only transport.');
    }

    public function test_providers_disable_redirects_and_record_only_safe_status_details(): void
    {
        Http::fake(function (Request $request, array $options) {
            $this->assertFalse($options['allow_redirects']);
            $this->assertSame('https', parse_url($request->url(), PHP_URL_SCHEME));

            return Http::response(['error' => 'sample private content'], 503);
        });
        foreach (['bulksmsbd', 'sslwireless'] as $driver) {
            app(SettingsService::class)->set(['sms.driver' => $driver]);
            $log = app(SmsManager::class)->send('01700000000', 'sample private content', 'portal.otp');
            $this->assertSame('failed', $log->status);
            $this->assertStringStartsWith('HTTP 503', $log->response);
            $this->assertStringNotContainsString('sample private content', $log->response);
        }
    }

    public function test_queued_sms_body_is_encrypted_and_can_be_read_by_the_worker(): void
    {
        Queue::connection('database')->push(new SendSmsJob('01700000000', 'sample private content', 'portal.otp'));
        $payload = DB::table('jobs')->sole()->payload;
        $this->assertStringNotContainsString('sample private content', $payload);
        $job = unserialize(Crypt::decrypt(json_decode($payload, true, flags: JSON_THROW_ON_ERROR)['data']['command']), ['allowed_classes' => [SendSmsJob::class]]);
        $this->assertSame('sample private content', $job->message);
    }

    public function test_login_and_guest_api_return_security_headers(): void
    {
        foreach ([$this->get('/login')->assertOk(), $this->getJson('/api/user')->assertUnauthorized()] as $response) {
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }
    }

    public function test_external_notification_links_return_to_the_inbox(): void
    {
        $user = userWithRole();
        $notification = DatabaseNotification::create([
            'id' => (string) Str::uuid(), 'type' => 'test',
            'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
            'data' => ['url' => 'https://external.example/help'],
        ]);
        $this->actingAs($user)->get(route('notifications.open', $notification->id))->assertRedirect(route('notifications.index'));
    }

    public function test_validation_flashes_only_non_secret_settings(): void
    {
        $this->actingAs(userWithRole())->put(route('settings.update', 'sms'), [
            'driver' => 'invalid', 'sender_id' => 'example', 'api_key' => 'fixture-only',
        ])->assertSessionHasErrors('driver')->assertSessionHas('_old_input.sender_id', 'example')
            ->assertSessionMissing('_old_input.api_key');
    }

    public function test_new_sms_endpoints_require_https(): void
    {
        $this->actingAs(userWithRole())->put(route('settings.update', 'sms'), [
            'driver' => 'bulksmsbd', 'api_url' => 'http://gateway.example/sms',
        ])->assertSessionHasErrors('api_url');
    }
}
