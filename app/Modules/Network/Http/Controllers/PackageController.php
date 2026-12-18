<?php

namespace App\Modules\Network\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\DataTables\PackageDataTable;
use App\Modules\Network\Http\Requests\PackageRequest;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PackageController extends Controller
{
    public function index(Request $request, PackageDataTable $table): Response|View
    {
        Gate::authorize('packages.view');

        return $table->respond($request) ?? view('network.packages.index', ['table' => $table]);
    }

    public function create(): View
    {
        Gate::authorize('packages.manage');

        return view('network.packages.form', [
            'package' => new Package(['connection_type' => 'pppoe', 'validity_days' => 30, 'is_active' => true, 'show_in_portal' => true]),
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $package = Package::query()->create($request->validated());

        return redirect()->route('packages.index')->with('success', __('Package :name created.', ['name' => $package->name]));
    }

    public function edit(Package $package): View
    {
        Gate::authorize('packages.manage');

        return view('network.packages.form', [
            'package' => $package,
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()->route('packages.index')->with('success', __('Changes saved.'));
    }

    public function toggle(Package $package): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('success', $package->is_active ? __(':name is now active.', ['name' => $package->name]) : __(':name has been deactivated.', ['name' => $package->name]));
    }

    public function destroy(Package $package): RedirectResponse
    {
        Gate::authorize('packages.manage');
        $package->delete();

        return redirect()->route('packages.index')->with('success', __(':name has been deleted.', ['name' => $package->name]));
    }
}
