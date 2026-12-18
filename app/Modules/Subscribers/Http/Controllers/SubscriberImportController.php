<?php

namespace App\Modules\Subscribers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Exceptions\NetworkException;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Exports\SubscriberTemplateExport;
use App\Modules\Subscribers\Services\SubscriberImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubscriberImportController extends Controller
{
    public function __construct(private SubscriberImportService $imports) {}

    public function create(Request $request): View
    {
        Gate::authorize('subscribers.import');

        $preview = null;
        $error = null;
        $router = $request->integer('router_id') ? Router::query()->find($request->integer('router_id')) : null;
        $service = in_array($request->query('service'), NetworkAccount::SERVICES, true) ? (string) $request->query('service') : 'pppoe';

        if ($router) {
            try {
                $preview = $this->imports->routerAccounts($router, $service);
            } catch (NetworkException $e) {
                $error = $e->getMessage();
            }
        }

        return view('subscribers.import', [
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'zones' => Zone::treeOptions(),
            'packages' => Package::query()->active()->orderBy('price')->get()->mapWithKeys(fn (Package $p) => [$p->id => $p->localName().' · '.($p->router_profile ?: '—')])->all(),
            'router' => $router,
            'service' => $service,
            'preview' => $preview,
            'error' => $error,
            'result' => session('import_result'),
            'tab' => $router ? 'router' : $request->query('tab', 'excel'),
        ]);
    }

    public function template(): BinaryFileResponse
    {
        Gate::authorize('subscribers.import');

        return Excel::download(new SubscriberTemplateExport, 'subscribers-import-template.xlsx');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('subscribers.import');

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
            'push' => ['nullable', 'boolean'],
        ], [], ['file' => __('File')]);

        $result = $this->imports->importFile($request->file('file'), $request->boolean('push'));

        return redirect()->route('subscriber-imports.create')
            ->with('import_result', $result)
            ->with($result['errors'] ? 'warning' : 'success', __(':count subscribers imported.', ['count' => num($result['created'])]));
    }

    public function router(Request $request): RedirectResponse
    {
        Gate::authorize('subscribers.import');

        $data = $request->validate([
            'router_id' => ['required', 'exists:routers,id'],
            'service' => ['required', Rule::in(NetworkAccount::SERVICES)],
            'zone_id' => ['required', 'exists:zones,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'usernames' => ['required', 'array', 'min:1'],
            'usernames.*' => ['string', 'max:64'],
        ], ['usernames.required' => __('Select at least one account to import.')], ['zone_id' => __('Zone')]);

        try {
            $count = $this->imports->importFromRouter(Router::query()->findOrFail($data['router_id']), $data['service'], $data['usernames'], (int) $data['zone_id'], $data['package_id'] ?? null);
        } catch (NetworkException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('subscribers.index')->with('success', __(':count subscribers imported.', ['count' => num($count)]));
    }
}
