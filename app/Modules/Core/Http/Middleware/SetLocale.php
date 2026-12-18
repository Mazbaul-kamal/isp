<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locale order: the signed-in user's choice, then the session (guests), then Settings → default language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['bn', 'en']);

        $locale = $request->user()->locale
            ?? ($request->hasSession() ? $request->session()->get('locale') : null)
            ?? setting('localization.default_locale', config('app.locale'));

        app()->setLocale(in_array($locale, $supported, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
