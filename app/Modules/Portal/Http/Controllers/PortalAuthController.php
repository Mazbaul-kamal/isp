<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\DemoAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Portal sign-in: mobile number / subscriber ID / PPPoE username → SMS code → (pick a line if the number has several).
 */
class PortalAuthController extends PortalBaseController
{
    public function __construct(private PortalOtpService $otp) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('subscriber')->check()) {
            return redirect()->route('portal.home');
        }

        return view('portal.auth.login');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:60']], [], ['login' => __('Mobile number or customer ID')]);

        if (! $this->otp->send($data['login'], $request->ip())) {
            return back()->exceptInput(...self::PRIVATE_INPUT)->withErrors(['login' => __('Please wait a minute before asking for another code.')]);
        }

        $request->session()->put('portal.login', $data['login']);

        return redirect()->route('portal.verify')->with('success', __('If this number or ID is registered with us, a 6-digit code has been sent to the mobile number on file.'));
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('portal.login')) {
            return redirect()->route('portal.login');
        }

        return view('portal.auth.verify', ['login' => (string) $request->session()->get('portal.login')]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $login = (string) $request->session()->get('portal.login', '');
        $data = $request->validate(['code' => ['required', 'string', 'max:12']], [], ['code' => __('Code')]);

        $phone = $login === '' ? null : $this->otp->verify($login, $data['code']);

        if ($phone === null) {
            return back()->withErrors(['code' => __('The code is wrong or has expired.')]);
        }

        $accounts = $this->otp->accounts($phone);
        $request->session()->regenerate();
        $request->session()->forget('portal.login');
        $request->session()->put('portal.phone', $phone);

        // Signed in with a specific ID or PPPoE name: open that line; otherwise the only line, or let them choose.
        $preferred = $accounts->first(fn (Subscriber $s): bool => strcasecmp($s->code, trim($login)) === 0 || $s->pppoe_username === trim($login));
        $subscriber = $preferred ?? ($accounts->count() === 1 ? $accounts->first() : null);

        if ($subscriber === null) {
            return redirect()->route('portal.accounts');
        }

        return $this->signIn($request, $subscriber);
    }

    /**
     * Open the sample customer on a public presentation site.
     */
    public function demo(Request $request): RedirectResponse
    {
        $subscriber = DemoAccess::customer();
        abort_if($subscriber === null, 404);
        $request->session()->regenerate();

        return $this->signIn($request, $subscriber);
    }

    /**
     * Lines on the verified mobile number.
     */
    public function accounts(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get('portal.phone');

        if (! is_string($phone)) {
            return redirect()->route('portal.login');
        }

        return view('portal.auth.accounts', ['accounts' => $this->otp->accounts($phone)]);
    }

    public function choose(Request $request, Subscriber $subscriber): RedirectResponse
    {
        $phone = $request->session()->get('portal.phone');
        abort_unless(is_string($phone) && $this->otp->accounts($phone)->contains('id', $subscriber->id), 404);

        return $this->signIn($request, $subscriber);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('subscriber')->logout();
        $request->session()->forget('portal');
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    private function signIn(Request $request, Subscriber $subscriber): RedirectResponse
    {
        Auth::guard('subscriber')->login($subscriber, remember: true);
        $subscriber->forceFill(['portal_login_at' => now()])->saveQuietly();
        activity('portal')->performedOn($subscriber)->event('login')->withProperties(['ip' => $request->ip()])->log('Signed in to the self-care portal');

        return redirect()->intended(route('portal.home'));
    }
}
