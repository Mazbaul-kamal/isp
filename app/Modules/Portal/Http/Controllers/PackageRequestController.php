<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Portal\DataTables\PackageRequestDataTable;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Portal\Services\PackageRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Office side of portal package requests.
 */
class PackageRequestController extends Controller
{
    public function __construct(private PackageRequestService $requests) {}

    public function index(Request $request, PackageRequestDataTable $table): Response|View
    {
        Gate::authorize('subscribers.package');

        return $table->respond($request) ?? view('portal.office.package-requests', [
            'table' => $table,
            'pending' => PackageRequest::query()->where('status', PackageRequest::STATUS_PENDING)->count(),
        ]);
    }

    public function approve(Request $request, PackageRequest $packageRequest): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.package');

        try {
            $this->requests->approve($packageRequest, $this->actor($request));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __(':name moved to :package.', ['name' => $packageRequest->subscriber->name, 'package' => $packageRequest->toPackage->name]), route('package-requests.index'));
    }

    public function rejectForm(PackageRequest $packageRequest): View
    {
        Gate::authorize('subscribers.package');

        return view('portal.office.reject', ['packageRequest' => $packageRequest]);
    }

    public function reject(Request $request, PackageRequest $packageRequest): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.package');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [], ['reason' => __('Reason')]);

        try {
            $this->requests->reject($packageRequest, $data['reason'], $this->actor($request));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Request rejected.'), route('package-requests.index'));
    }

    private function actor(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
