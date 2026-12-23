<?php

namespace App\Modules\Mobile\Http\Middleware;

use App\Models\User;
use App\Modules\Mobile\MobileAccess;
use App\Modules\Subscribers\Models\Subscriber;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class MobileSession
{
    private function isPersistedToken(?HasAbilities $token): bool
    {
        return $token instanceof PersonalAccessToken && $token->exists;
    }

    public function handle(Request $request, Closure $next, string $area): Response
    {
        $actor = $request->user();
        if ($area === 'legacy') {
            $token = $actor instanceof User ? $actor->currentAccessToken() : null;
            if (! $token instanceof PersonalAccessToken || ! in_array('field', $token->abilities ?? [], true)) {
                return $next($request);
            }
            $area = 'field';
        }
        $originalGuard = Auth::getDefaultDriver();
        abort_unless($actor instanceof Subscriber || $actor instanceof User, 401);
        $token = $actor->currentAccessToken();
        abort_unless($this->isPersistedToken($token), 401);
        app()->setLocale($request->getPreferredLanguage(['bn', 'en']) ?? 'bn');
        if ($area === 'customer') {
            abort_unless($actor instanceof Subscriber && $actor->tokenCan('customer'), 403);
            abort_unless($actor->status !== 'terminated' && $actor->tokenCan('phone:'.$actor->phone), 401);
            Auth::shouldUse('nobody');
            $request->setUserResolver(fn () => $actor);
        } else {
            abort_unless($actor instanceof User && $actor->tokenCan('field'), 403);
            abort_unless($actor->isActive() && $actor->tokenCan(MobileAccess::credentialVersion($actor)) && ! MobileAccess::needsEnrollment($actor), 401);
            $roles = MobileAccess::fieldRoles($actor);
            abort_unless($area === 'field' ? $roles !== [] : in_array($area, $roles, true), 403);
        }
        try {
            return $next($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } finally {
            if ($area === 'customer') {
                Auth::shouldUse($originalGuard);
            }
        }
    }
}
