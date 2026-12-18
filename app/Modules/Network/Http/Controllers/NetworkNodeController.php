<?php

namespace App\Modules\Network\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\DataTables\NetworkNodeDataTable;
use App\Modules\Network\Http\Requests\NetworkNodeRequest;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NetworkNodeController extends Controller
{
    public function index(Request $request, NetworkNodeDataTable $table): Response|View
    {
        Gate::authorize('zones.view');

        return $table->respond($request) ?? view('network.nodes.index', ['table' => $table]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('zones.manage');

        return view('network.nodes.form', [
            'node' => new NetworkNode(['type' => $request->query('type', 'box')]),
            ...$this->formData(),
        ]);
    }

    public function store(NetworkNodeRequest $request): JsonResponse|RedirectResponse
    {
        $node = NetworkNode::query()->create($request->validated());

        return $this->done($request, __(':name added.', ['name' => $node->name]));
    }

    public function edit(NetworkNode $node): View
    {
        Gate::authorize('zones.manage');

        return view('network.nodes.form', ['node' => $node, ...$this->formData($node)]);
    }

    public function update(NetworkNodeRequest $request, NetworkNode $node): JsonResponse|RedirectResponse
    {
        $node->update($request->validated());

        return $this->done($request, __('Changes saved.'));
    }

    public function destroy(Request $request, NetworkNode $node): JsonResponse|RedirectResponse
    {
        Gate::authorize('zones.manage');

        if ($node->children()->exists()) {
            return $this->failed($request, __('Other equipment is connected from this one. Move it first.'));
        }

        $node->delete();

        return $this->done($request, __(':name has been deleted.', ['name' => $node->name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?NetworkNode $node = null): array
    {
        return [
            'zones' => Zone::treeOptions(),
            'parents' => NetworkNode::query()
                ->when($node?->exists, fn ($q) => $q->whereKeyNot($node->id))
                ->orderBy('type')->orderBy('name')->get()
                ->mapWithKeys(fn (NetworkNode $n) => [$n->id => $n->label()])->all(),
        ];
    }
}
