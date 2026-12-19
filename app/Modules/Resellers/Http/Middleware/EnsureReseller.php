<?php

namespace App\Modules\Resellers\Http\Middleware;

use App\Models\User;
use App\Modules\Resellers\Models\Reseller;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reseller panel guard: the login must belong to an active reseller and hold reseller.panel.
 * The reseller is put on the request as the "reseller" attribute.
 */
class EnsureReseller
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $reseller = $user instanceof User && $user->reseller_id ? Reseller::query()->find($user->reseller_id) : null;

        abort_unless($reseller && $user->can('reseller.panel'), 403, __('This page is only for reseller accounts.'));
        abort_unless($reseller->isActive(), 403, __('Your reseller account is suspended. Please contact the office.'));

        $request->attributes->set('reseller', $reseller);

        return $next($request);
    }
}
