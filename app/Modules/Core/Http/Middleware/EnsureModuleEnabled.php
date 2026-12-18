<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\Services\ModuleRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "module:{key}": 404 when the module is switched off in Settings → Modules.
 */
class EnsureModuleEnabled
{
    public function __construct(private ModuleRegistry $modules) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless($this->modules->isEnabled($module), 404);

        return $next($request);
    }
}
