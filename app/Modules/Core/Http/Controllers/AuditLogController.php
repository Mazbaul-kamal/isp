<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\DataTables\AuditLogDataTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\Response;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogDataTable $table): Response|View
    {
        Gate::authorize('audit.view');

        return $table->respond($request) ?? view('core.audit.index', ['table' => $table]);
    }

    public function show(Activity $activity): View
    {
        Gate::authorize('audit.view');

        return view('core.audit.show', ['activity' => $activity->load('causer')]);
    }
}
