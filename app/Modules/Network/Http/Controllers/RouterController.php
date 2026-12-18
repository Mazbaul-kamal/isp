<?php

namespace App\Modules\Network\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\DataTables\RouterDataTable;
use App\Modules\Network\Exceptions\NetworkException;
use App\Modules\Network\Http\Requests\RouterRequest;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Network\Services\NetworkManager;
use App\Modules\Network\Services\RouterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RouterController extends Controller
{
    public function __construct(private RouterService $routers, private NetworkManager $network) {}

    public function index(Request $request, RouterDataTable $table): Response|View
    {
        Gate::authorize('routers.view');

        return $table->respond($request) ?? view('network.routers.index', [
            'table' => $table,
            'demoMode' => $this->network->demoMode(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('routers.manage');

        return view('network.routers.form', ['router' => new Router(['api_port' => 8728, 'driver' => 'mikrotik', 'is_active' => true]), 'zones' => Zone::treeOptions()]);
    }

    public function store(RouterRequest $request): RedirectResponse
    {
        $router = $this->routers->save(new Router, $request->validated());

        try {
            $info = $this->routers->check($router);
            $message = __('Router added and connected: :identity (:version).', ['identity' => $info->identity, 'version' => $info->version]);
        } catch (NetworkException $e) {
            return redirect()->route('routers.show', $router)->with('warning', __('Router saved, but the connection failed: :error', ['error' => $e->getMessage()]));
        }

        return redirect()->route('routers.show', $router)->with('success', $message);
    }

    public function show(Router $router): View
    {
        Gate::authorize('routers.view');

        $live = null;
        $error = null;

        try {
            $driver = $this->network->driver($router);
            $live = [
                'info' => $this->routers->check($router),
                'sessions' => $driver->activeSessions(),
                'profiles' => $driver->profiles(),
                'pools' => $driver->ipPools(),
            ];
        } catch (NetworkException $e) {
            $error = $e->getMessage();
        }

        return view('network.routers.show', [
            'router' => $router->load('zone', 'ipPools'),
            'live' => $live,
            'error' => $error,
            'demoMode' => $this->network->demoMode(),
        ]);
    }

    public function edit(Router $router): View
    {
        Gate::authorize('routers.manage');

        return view('network.routers.form', ['router' => $router, 'zones' => Zone::treeOptions()]);
    }

    public function update(RouterRequest $request, Router $router): RedirectResponse
    {
        $this->routers->save($router, $request->validated());

        return redirect()->route('routers.show', $router)->with('success', __('Changes saved.'));
    }

    public function destroy(Router $router): RedirectResponse
    {
        Gate::authorize('routers.manage');
        $router->delete();

        return redirect()->route('routers.index')->with('success', __(':name has been deleted.', ['name' => $router->name]));
    }

    public function test(Request $request, Router $router): JsonResponse|RedirectResponse
    {
        Gate::authorize('routers.manage');

        try {
            $info = $this->routers->check($router);
        } catch (NetworkException $e) {
            return $this->failed($request, __('Connection failed: :error', ['error' => $e->getMessage()]));
        }

        return $this->done($request, __('Connected: :identity (:version).', ['identity' => $info->identity, 'version' => $info->version]));
    }

    /**
     * Profile names for the package form.
     */
    public function profiles(Router $router): JsonResponse
    {
        Gate::authorize('packages.manage');

        try {
            return response()->json(['profiles' => $this->network->driver($router)->profiles()]);
        } catch (NetworkException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function importPools(Request $request, Router $router): JsonResponse|RedirectResponse
    {
        Gate::authorize('routers.manage');

        try {
            $count = $this->routers->importPools($router);
        } catch (NetworkException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __(':count new IP pools imported.', ['count' => num($count)]));
    }
}
