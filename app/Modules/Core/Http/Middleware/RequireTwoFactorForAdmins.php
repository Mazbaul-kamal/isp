<?php

namespace App\Modules\Core\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When Settings → Security requires it, admin roles must turn on 2FA before using the panel.
 */
class RequireTwoFactorForAdmins
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! setting('security.require_2fa_for_admins', false)) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled() || ! $user->hasAnyRole((array) setting('security.admin_roles', []))) {
            return $next($request);
        }

        if ($request->routeIs('profile.*', 'logout', 'two-factor.*', 'password.confirm*', 'locale.update', 'theme.update')
            || $request->is('user/*')) {
            return $next($request);
        }

        return redirect()->route('profile.security')
            ->with('warning', __('Two-factor authentication is required for your role. Please turn it on to continue.'));
    }
}
