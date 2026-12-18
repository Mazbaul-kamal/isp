<?php

namespace App\Modules\Subscribers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Subscribers\DataTables\NetworkSyncLogDataTable;
use App\Modules\Subscribers\Jobs\NetworkSyncJob;
use App\Modules\Subscribers\Models\NetworkSyncLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NetworkSyncLogController extends Controller
{
    public function index(Request $request, NetworkSyncLogDataTable $table): Response|View
    {
        Gate::authorize('subscribers.sync');

        return $table->respond($request) ?? view('subscribers.sync-logs', [
            'table' => $table,
            'failed' => NetworkSyncLog::query()->where('status', 'failed')->count(),
        ]);
    }

    public function retry(Request $request, NetworkSyncLog $log): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.sync');
        $this->requeue($log);

        return $this->done($request, __('Sent to the router again.'));
    }

    public function retryFailed(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.sync');
        $logs = NetworkSyncLog::query()->where('status', 'failed')->limit(500)->get();
        $logs->each(fn (NetworkSyncLog $log) => $this->requeue($log));

        return $this->done($request, __(':count failed changes sent again.', ['count' => num($logs->count())]));
    }

    private function requeue(NetworkSyncLog $log): void
    {
        $log->update(['status' => 'pending', 'attempts' => 0, 'error' => null]);
        NetworkSyncJob::dispatch($log->id);
    }
}
