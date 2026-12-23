<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    public const PRIVATE_INPUT = [
        'password', 'password_confirmation', 'current_password', 'api_key', 'pppoe_password',
        'radius_secret', 'login_password', 'login_password_confirmation', 'code', 'recovery_code',
    ];

    /**
     * Success response for both normal and AJAX (offcanvas) forms:
     * JSON {message, redirect} for fetch(), otherwise a redirect with a success flash.
     */
    protected function done(Request $request, string $message, ?string $redirect = null): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => $redirect]);
        }

        return ($redirect ? redirect($redirect) : back())->with('success', $message);
    }

    protected function failed(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->exceptInput(...self::PRIVATE_INPUT)->with('error', $message);
    }
}
