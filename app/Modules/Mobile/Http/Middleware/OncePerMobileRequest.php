<?php

namespace App\Modules\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class OncePerMobileRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && Str::isUuid($key), 422, __('A request ID is required.'));
        $actor = $request->user();
        $sessionId = $actor->currentAccessToken()->getKey();
        $fields = $request->input();
        ksort($fields);
        $fingerprint = hash('sha256', $request->path().'|'.json_encode($fields, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($request, $next, $key, $sessionId, $fingerprint): Response {
            abort_unless(DB::table('personal_access_tokens')->where('id', $sessionId)->lockForUpdate()->first() !== null, 401);
            $receipts = DB::table('mobile_write_receipts')->where('session_id', $sessionId)->where('request_id', $key);
            if ($previous = $receipts->first()) {
                abort_unless($previous->fingerprint === $fingerprint, 409);

                return response($previous->response, $previous->status, ['Content-Type' => 'application/json']);
            }
            $response = $next($request);
            if ($response->isSuccessful()) {
                DB::table('mobile_write_receipts')->insert(['session_id' => $sessionId, 'request_id' => $key,
                    'fingerprint' => $fingerprint, 'response' => $response->getContent(), 'status' => $response->getStatusCode()]);
            }

            return $response;
        });
    }
}
