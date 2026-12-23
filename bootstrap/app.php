<?php

use App\Http\Controllers\Controller;
use App\Http\Middleware\SecurityHeaders;
use App\Modules\Core\Http\Middleware\EnsureModuleEnabled;
use App\Modules\Core\Http\Middleware\EnsureUserIsActive;
use App\Modules\Core\Http\Middleware\RequireTwoFactorForAdmins;
use App\Modules\Core\Http\Middleware\SetLocale;
use App\Modules\Portal\Http\Middleware\EnsurePortalSubscriber;
use App\Modules\Resellers\Http\Middleware\EnsureReseller;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth', '2fa.admin', 'throttle:60,1']])
    ->withCommands(glob(__DIR__.'/../app/Modules/*/Console', GLOB_ONLYDIR) ?: [])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SecurityHeaders::class);
        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'module' => EnsureModuleEnabled::class,
            '2fa.admin' => RequireTwoFactorForAdmins::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'reseller' => EnsureReseller::class,
            'portal.subscriber' => EnsurePortalSubscriber::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('portal', 'portal/*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(Controller::PRIVATE_INPUT);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
