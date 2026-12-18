<?php

namespace App\Modules\Network\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Upazila;
use App\Modules\Network\DataTables\ZoneDataTable;
use App\Modules\Network\Http\Requests\ZoneRequest;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ZoneController extends Controller
{
    public function index(Request $request, ZoneDataTable $table): Response|View
    {
        Gate::authorize('zones.view');

        return $table->respond($request) ?? view('network.zones.index', ['table' => $table]);
    }

    public function create(): View
    {
        Gate::authorize('zones.manage');

        return view('network.zones.form', ['zone' => new Zone(['is_active' => true]), ...$this->formData()]);
    }

    public function store(ZoneRequest $request): JsonResponse|RedirectResponse
    {
        $zone = Zone::query()->create($request->validated());

        return $this->done($request, __('Zone :name added.', ['name' => $zone->name]));
    }

    public function edit(Zone $zone): View
    {
        Gate::authorize('zones.manage');

        return view('network.zones.form', ['zone' => $zone, ...$this->formData($zone)]);
    }

    public function update(ZoneRequest $request, Zone $zone): JsonResponse|RedirectResponse
    {
        $zone->update($request->validated());

        return $this->done($request, __('Changes saved.'));
    }

    public function destroy(Request $request, Zone $zone): JsonResponse|RedirectResponse
    {
        Gate::authorize('zones.manage');

        if ($zone->children()->exists()) {
            return $this->failed($request, __('This zone has sub-zones. Move or delete them first.'));
        }

        if (Router::query()->where('zone_id', $zone->id)->exists()) {
            return $this->failed($request, __('Routers are assigned to this zone. Move them first.'));
        }

        $zone->delete();

        return $this->done($request, __(':name has been deleted.', ['name' => $zone->name]));
    }

    /**
     * Top-bar zone switcher: remembers the working zone for this session.
     */
    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['zone_id' => ['nullable', 'integer', 'exists:zones,id']]);

        if (empty($data['zone_id'])) {
            $request->session()->forget('zone_id');
        } else {
            $request->session()->put('zone_id', (int) $data['zone_id']);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Zone $zone = null): array
    {
        return [
            'parents' => Zone::treeOptions($zone?->exists ? $zone->descendantIds() : []),
            'upazilas' => Upazila::query()->with('district')->orderBy('name')->get()
                ->mapWithKeys(fn (Upazila $u) => [$u->id => $u->localName().', '.$u->district->localName()])->all(),
        ];
    }
}
