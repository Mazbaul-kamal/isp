<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\DataTables\SubmissionDataTable;
use App\Modules\Billing\Models\CollectorSubmission;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\PaymentService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Collectors hand over their cash; the office counts it and records what it got.
 */
class SubmissionController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request, SubmissionDataTable $table): Response|View
    {
        Gate::authorize('payments.reconcile');

        $inHand = Payment::query()->where('method', 'cash')->where('status', Payment::STATUS_VERIFIED)
            ->whereNull('submission_id')->where('source', 'collector')
            ->toBase()
            ->selectRaw('collected_by, SUM(amount) as total, COUNT(*) as payments')
            ->groupBy('collected_by')->get();
        $collectors = User::query()->withTrashed()->whereKey($inHand->pluck('collected_by'))->pluck('name', 'id');

        return $table->respond($request) ?? view('billing.submissions.index', [
            'table' => $table,
            'inHand' => $inHand->map(fn ($row): array => [
                'name' => $collectors[$row->collected_by] ?? '—',
                'total' => (float) $row->total,
                'payments' => (int) $row->payments,
            ])->sortByDesc('total')->values(),
            'waiting' => CollectorSubmission::query()->where('status', CollectorSubmission::STATUS_PENDING)->sum('amount'),
        ]);
    }

    public function show(CollectorSubmission $submission): View
    {
        Gate::authorize('payments.reconcile');

        return view('billing.submissions.show', [
            'submission' => $submission->load(['collector:id,name', 'receiver:id,name', 'payments.subscriber:id,code,name']),
        ]);
    }

    public function receiveForm(CollectorSubmission $submission): View
    {
        Gate::authorize('payments.reconcile');
        abort_unless($submission->isPending(), 404);

        return view('billing.submissions.receive', ['submission' => $submission->load('collector:id,name')]);
    }

    public function receive(Request $request, CollectorSubmission $submission): JsonResponse|RedirectResponse
    {
        Gate::authorize('payments.reconcile');

        if (is_string($request->input('received_amount'))) {
            $request->merge(['received_amount' => str_replace(',', '', Format::toAsciiDigits($request->input('received_amount')))]);
        }

        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'receive_note' => ['nullable', 'string', 'max:255'],
        ], [], ['received_amount' => __('Amount received'), 'receive_note' => __('Note')]);

        if (round((float) $data['received_amount'], 2) !== round((float) $submission->amount, 2) && blank($data['receive_note'] ?? null)) {
            throw ValidationException::withMessages(['receive_note' => __('Write why the amount is different.')]);
        }

        try {
            $this->payments->receiveSubmission($submission, $data['received_amount'], $data['receive_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __(':amount received from :name.', [
            'amount' => Format::money($data['received_amount']),
            'name' => $submission->collector->name ?? '',
        ]), route('submissions.show', $submission));
    }
}
