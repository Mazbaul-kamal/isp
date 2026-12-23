<?php

namespace App\Modules\Portal\Services;

use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Portal\Models\PortalOtp;
use App\Modules\Subscribers\Models\Subscriber;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One-time SMS codes for the self-care portal.
 *
 * A customer types their mobile number, subscriber ID or PPPoE username. The code always goes to the
 * mobile number on file, and the answer never says whether the account exists (no number harvesting).
 */
class PortalOtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    /**
     * Subscribers who may sign in: not terminated, not deleted, with a mobile number.
     *
     * @return Collection<int, Subscriber>
     */
    public function accounts(string $phone): Collection
    {
        return Subscriber::query()->where('phone', $phone)->where('status', '!=', Subscriber::STATUS_TERMINATED)
            ->with('package:id,name,name_bn')->orderBy('code')->get();
    }

    /**
     * Mobile number on file for what the customer typed, or null.
     */
    public function resolvePhone(string $identifier): ?string
    {
        $identifier = trim($identifier);
        $phone = BdPhone::normalize($identifier);

        if ($phone !== null && preg_match('/^01[3-9]\d{8}$/', $phone) && $this->accounts($phone)->isNotEmpty()) {
            return $phone;
        }

        $subscriber = Subscriber::query()->where('status', '!=', Subscriber::STATUS_TERMINATED)->whereNotNull('phone')
            ->where(fn ($q) => $q->where('code', strtoupper($identifier))->orWhere('pppoe_username', $identifier))
            ->first();

        return $subscriber?->phone;
    }

    /**
     * Send a code if the identifier matches an account and the limits allow.
     * Returns false only when rate limited; an unknown account looks like a success.
     */
    public function send(string $identifier, ?string $ip = null): bool
    {
        $ipKey = 'portal-otp-ip:'.($ip ?? 'none');

        if (RateLimiter::tooManyAttempts($ipKey, 20)) {
            return false;
        }

        RateLimiter::hit($ipKey, 3600);
        $identifierKey = 'portal-otp-identifier:'.hash('sha256', mb_strtolower(trim($identifier)));
        if (RateLimiter::tooManyAttempts($identifierKey, 1)) {
            return false;
        }
        RateLimiter::hit($identifierKey, 60);

        $phone = $this->resolvePhone($identifier);
        if ($phone === null) {
            return true;
        }

        $minuteKey = 'portal-otp-min:'.$phone;
        $hourKey = 'portal-otp-hour:'.$phone;

        if (RateLimiter::tooManyAttempts($minuteKey, 1) || RateLimiter::tooManyAttempts($hourKey, 5)) {
            return true;
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);

        $code = (string) random_int(100000, 999999);
        PortalOtp::query()->where('phone', $phone)->whereNull('used_at')->update(['used_at' => now()]);
        PortalOtp::query()->create(['phone' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::TTL_MINUTES), 'ip' => $ip]);

        $message = strtr((string) setting('portal.otp_template'), [
            '{code}' => $code,
            '{minutes}' => Format::digits((string) self::TTL_MINUTES),
            '{company}' => (string) (setting('general.company_name_bn') ?: setting('general.company_name')),
        ]);
        SendSmsJob::dispatch($phone, $message, 'portal.otp');

        return true;
    }

    /**
     * Check a code. Returns the verified mobile number, or null.
     */
    public function verify(string $identifier, string $code): ?string
    {
        $phone = $this->resolvePhone($identifier);

        if ($phone === null) {
            return null;
        }

        return DB::transaction(function () use ($phone, $code): ?string {
            $otp = PortalOtp::query()->where('phone', $phone)->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->lockForUpdate()->first();

            if ($otp === null || $otp->attempts >= self::MAX_ATTEMPTS) {
                return null;
            }

            if (! Hash::check(Format::toAsciiDigits(trim($code)), $otp->code_hash)) {
                $otp->increment('attempts');

                return null;
            }

            $otp->forceFill(['used_at' => now()])->save();

            return $phone;
        });
    }

    /**
     * "01*******33" for the code screen.
     */
    public static function mask(string $phone): string
    {
        return substr($phone, 0, 2).str_repeat('*', max(0, strlen($phone) - 4)).substr($phone, -2);
    }
}
