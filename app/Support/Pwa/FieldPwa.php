<?php

namespace App\Support\Pwa;

use Illuminate\Http\Response;

/**
 * Manifest and service worker for the installable field apps (collector, technician).
 * Each app has its own scope, so both can be installed on the same phone.
 */
class FieldPwa
{
    public static function manifest(string $label, string $startRoute, string $scope): Response
    {
        $name = (string) setting('general.company_name');

        return response((string) json_encode([
            'name' => $name.' · '.$label,
            'short_name' => $label,
            'start_url' => route($startRoute, absolute: false),
            'scope' => $scope,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => '#0B7A5A',
            'lang' => app()->getLocale(),
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, ['Content-Type' => 'application/manifest+json']);
    }

    public static function serviceWorker(string $app, string $offlineRoute, string $scope): Response
    {
        return response(view('pwa.sw', ['app' => $app, 'offline' => route($offlineRoute, absolute: false)])->render(), 200, [
            'Content-Type' => 'application/javascript',
            'Service-Worker-Allowed' => $scope,
            'Cache-Control' => 'no-cache',
        ]);
    }
}
