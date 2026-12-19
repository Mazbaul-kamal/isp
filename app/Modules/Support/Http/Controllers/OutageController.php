<?php

namespace App\Modules\Support\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\Models\Zone;
use App\Modules\Support\DataTables\OutageDataTable;
use App\Modules\Support\Http\Requests\OutageRequest;
use App\Modules\Support\Models\Outage;
use App\Modules\Support\Services\OutageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class OutageController extends Controller
{
    public function __construct(private OutageService $outages) {}

    public function index(Request $request, OutageDataTable $table): Response|View
    {
        Gate::authorize('tickets.view');

        return $table->respond($request) ?? view('support.outages.index', [
            'table' => $table,
            'ongoing' => Outage::query()->active()->with('zones:id,name,name_bn')->latest('starts_at')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('outages.manage');

        return view('support.outages.create', ['zones' => Zone::treeOptions()]);
    }

    public function store(OutageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $outage = $this->outages->create(
            ['title' => $data['title'], 'message' => $data['message'], 'starts_at' => $data['starts_at'], 'expected_end_at' => $data['expected_end_at'] ?? null],
            array_map('intval', $data['zones']),
            (bool) $data['send_sms'],
        );

        return redirect()->route('outages.index')->with('success', $outage->sms_count > 0
            ? __('Outage announced. :count SMS queued.', ['count' => $outage->sms_count])
            : __('Outage announced.'));
    }

    public function resolveForm(Outage $outage): View
    {
        Gate::authorize('outages.manage');

        return view('support.outages.resolve', ['outage' => $outage, 'recipients' => count($this->outages->phones($outage))]);
    }

    public function resolve(Request $request, Outage $outage): JsonResponse|RedirectResponse
    {
        Gate::authorize('outages.manage');

        try {
            $sent = $this->outages->resolve($outage, $request->boolean('send_sms'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, $sent > 0 ? __('Marked as restored. :count SMS queued.', ['count' => $sent]) : __('Marked as restored.'), route('outages.index'));
    }
}
