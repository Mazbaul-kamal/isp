<?php

namespace App\Modules\Mobile\Jobs;

use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class DeliverCustomerPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $deviceId, public string $event) {}

    public function handle(ModuleRegistry $modules): void
    {
        if (! $modules->isEnabled('portal')) {
            return;
        }
        $device = DB::table('mobile_push_devices')->where('id', $this->deviceId)->first();
        if (! $device) {
            return;
        }
        $session = PersonalAccessToken::find($device->session_id);
        $s = $session?->tokenable;
        if (! $session || ! $s instanceof Subscriber || $s->status === 'terminated' || ! $session->can('customer') ||
            ! $session->can('phone:'.$s->phone) || $session->expires_at?->isPast()) {
            return;
        }
        $project = config('services.mobile_push.project');
        if (! $project) {
            return;
        }
        $file = config('services.mobile_push.access_token_file');
        $bearer = $file && is_readable($file) ? trim((string) file_get_contents($file)) : '';
        if ($bearer === '') {
            throw new RuntimeException('FCM access token unavailable.');
        }
        $body = match ($this->event) {
            'bill_due' => ['আপনার বিল পরিশোধের সময় হয়েছে।', 'Your bill is due.'],
            'payment_verified' => ['আপনার পেমেন্ট যাচাই হয়েছে।', 'Your payment has been verified.'],
            'outage' => ['আপনার এলাকায় নেটওয়ার্ক বিভ্রাটের খবর আছে।', 'There is a network outage in your area.'],
            default => throw new RuntimeException('Unsupported mobile notification event.'),
        };
        $response = Http::withoutRedirecting()->withToken($bearer)->timeout(10)->post('https://fcm.googleapis.com/v1/projects/'.rawurlencode($project).'/messages:send', [
            'message' => ['token' => Crypt::decryptString($device->registration), 'notification' => ['title' => config('app.product_name'), 'body' => $body[$device->locale === 'bn' ? 0 : 1]], 'data' => ['event' => $this->event]],
        ]);
        if ($response->json('error.details.0.errorCode') === 'UNREGISTERED') {
            DB::table('mobile_push_devices')->where('id', $device->id)->where('token_hash', $device->token_hash)->delete();
        } elseif (! $response->successful()) {
            throw new RuntimeException('FCM delivery returned HTTP '.$response->status().'.');
        }
    }
}
