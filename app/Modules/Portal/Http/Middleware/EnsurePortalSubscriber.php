<?php

namespace App\Modules\Portal\Http\Middleware;

use App\Modules\Subscribers\Models\Subscriber;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs after auth:subscriber. Signs out a terminated (or deleted) connection, then makes the
 * default guard "nobody" so staff-attribution code (auth()->id()) records no staff member,
 * even if a staff login exists in the same browser.
 */
class EnsurePortalSubscriber
{
    public function handle(Request $request, Closure $next): Response
    {
        $subscriber = Auth::guard('subscriber')->user();

        if (! $subscriber instanceof Subscriber || $subscriber->status === Subscriber::STATUS_TERMINATED || $subscriber->trashed()) {
            Auth::guard('subscriber')->logout();
            $request->session()->forget('portal');

            return redirect()->route('portal.login')->withErrors(['login' => __('This connection is closed. Please contact the office.')]);
        }

        Auth::shouldUse('nobody');

        return $next($request);
    }
}
