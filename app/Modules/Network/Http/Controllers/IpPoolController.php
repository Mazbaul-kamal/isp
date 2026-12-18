<?php

namespace App\Modules\Network\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\DataTables\IpPoolDataTable;
use App\Modules\Network\Http\Requests\IpPoolRequest;
use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class IpPoolController extends Controller
{
    public function index(Request $request, IpPoolDataTable $table): Response|View
    {
        Gate::authorize('routers.view');

        return $table->respond($request) ?? view('network.pools.index', [
            'table' => $table,
            'routers' => Router::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('routers.manage');

        return view('network.pools.form', [
            'pool' => new IpPool(['type' => 'dynamic', 'router_id' => $request->integer('router_id') ?: null]),
            'routers' => Router::query()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(IpPoolRequest $request): JsonResponse|RedirectResponse
    {
        $pool = IpPool::query()->create($request->validated());

        return $this->done($request, __('IP pool :name added.', ['name' => $pool->name]));
    }

    public function edit(IpPool $pool): View
    {
        Gate::authorize('routers.manage');

        return view('network.pools.form', ['pool' => $pool, 'routers' => Router::query()->orderBy('name')->pluck('name', 'id')]);
    }

    public function update(IpPoolRequest $request, IpPool $pool): JsonResponse|RedirectResponse
    {
        $pool->update($request->validated());

        return $this->done($request, __('Changes saved.'));
    }

    public function destroy(Request $request, IpPool $pool): JsonResponse|RedirectResponse
    {
        Gate::authorize('routers.manage');
        $pool->delete();

        return $this->done($request, __(':name has been deleted.', ['name' => $pool->name]));
    }
}
