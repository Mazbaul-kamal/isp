<?php

namespace App\Modules\Mobile\Http\Controllers;

use App\Models\User;
use App\Modules\Mobile\MobileAccess;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

class MobileSessionController
{
    public function send(Request $request, PortalOtpService $otp): JsonResponse
    {
        $data = $request->validate(['login' => 'required|string|max:120']);
        abort_unless($otp->send($data['login'], $request->ip()), 429);

        return response()->json(['sent' => true]);
    }

    public function verify(Request $request, PortalOtpService $otp): JsonResponse
    {
        $data = $request->validate(['login' => 'required|string|max:120', 'code' => 'required|string|max:8']);
        $phone = $otp->verify($data['login'], $data['code']);
        abort_unless($phone !== null, 422, __('Invalid verification code.'));
        $accounts = $otp->accounts($phone);
        $customer = $accounts->first(fn (Subscriber $s): bool => strcasecmp($s->code, $data['login']) === 0 || $s->pppoe_username === $data['login']) ?? $accounts->firstOrFail();

        return $this->customerToken($customer);
    }

    public function switchAccount(Request $request, Subscriber $subscriber): JsonResponse
    {
        abort_unless($subscriber->phone === $request->user()->phone && $subscriber->status !== 'terminated', 404);

        return DB::transaction(function () use ($request, $subscriber): JsonResponse {
            $request->user()->currentAccessToken()->delete();

            return $this->customerToken($subscriber);
        });
    }

    private function customerToken(Subscriber $subscriber): JsonResponse
    {
        return response()->json(['token' => $subscriber->createToken('Customer app', ['customer', 'phone:'.$subscriber->phone], now()->addDays(30))->plainTextToken]);
    }

    public function staff(Request $request, TwoFactorAuthenticationProvider $provider): JsonResponse
    {
        $request->validate(['login' => 'required|string|max:160', 'password' => 'required|string|max:255', 'code' => 'nullable|digits:6']);
        $user = (Fortify::$authenticateUsingCallback)($request);
        abort_unless($user instanceof User, 422, __('auth.failed'));
        abort_unless(MobileAccess::fieldRoles($user) !== [] && ! MobileAccess::needsEnrollment($user), 403);
        if ($user->hasTwoFactorEnabled()) {
            abort_unless($request->filled('code') && $provider->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $request->input('code')), 422, __('Enter your authenticator code.'));
        }

        return response()->json(['token' => $user->createToken('Field app', ['field', MobileAccess::credentialVersion($user)], now()->addDays(7))->plainTextToken]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['signed_out' => true]);
    }
}
