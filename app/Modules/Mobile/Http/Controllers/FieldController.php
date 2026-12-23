<?php

namespace App\Modules\Mobile\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Http\Requests\PaymentRequest;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingNotifier;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Mobile\MobileAccess;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Http\Requests\ProgressRequest;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Services\TicketService;
use App\Modules\Technician\Http\Controllers\TechnicianController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FieldController
{
    private function staff(Request $r): User
    {
        $u = $r->user();
        abort_unless($u instanceof User, 403);

        return $u;
    }

    public function home(Request $request, PaymentService $payments): JsonResponse
    {
        $user = $this->staff($request);
        $roles = MobileAccess::fieldRoles($user);

        return response()->json(['name' => $user->name, 'roles' => $roles, 'cash' => in_array('collector', $roles, true) ? $payments->cashInHand($user) : null]);
    }

    public function dues(Request $request): JsonResponse
    {
        $zones = $this->staff($request)->workZoneIds();
        $q = trim((string) $request->query('q', ''));
        $rows = Subscriber::query()->when($zones !== null, fn ($s) => $s->whereIn('zone_id', $zones))
            ->select(['id', 'code', 'name'])->withSum(['invoices as due' => fn ($i) => $i->open()], 'due')
            ->whereHas('invoices', fn ($i) => $i->open())->when($q !== '', fn ($s) => $s->where(fn ($w) => $w->where('code', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('phone', $q)))
            ->orderBy('code')->paginate(20);

        return response()->json($rows);
    }

    public function collect(PaymentRequest $request, Subscriber $subscriber, PaymentService $payments): JsonResponse
    {
        $staff = $this->staff($request);
        $zones = $staff->workZoneIds();
        abort_unless($zones === null || in_array($subscriber->zone_id, $zones, true), 404);
        $p = $payments->receive($subscriber, $request->validated(), 'collector', $staff);

        return response()->json($p->only(['id', 'amount', 'receipt_no', 'status']), 201);
    }

    public function receipts(Request $request): JsonResponse
    {
        return response()->json(Payment::query()->where('collected_by', $this->staff($request)->id)->where('source', 'collector')->latest('id')
            ->paginate(20, ['id', 'receipt_no', 'amount', 'method', 'status']));
    }

    public function sms(Request $request, Payment $payment, BillingNotifier $notifier, BillingService $billing): JsonResponse
    {
        abort_unless($payment->collected_by === $this->staff($request)->id && $payment->source === 'collector', 404);
        abort_unless($payment->isVerified() && $notifier->payment($payment, $billing->outstanding($payment->subscriber)), 422, __('SMS could not be sent. Check the subscriber\'s mobile number and the SMS settings.'));

        return response()->json(['queued' => true]);
    }

    public function submit(Request $request, PaymentService $payments): JsonResponse
    {
        $note = $request->validate(['note' => 'nullable|string|max:255']);
        $submission = $payments->submit($this->staff($request), $note['note'] ?? null);

        return response()->json($submission->only(['id', 'number', 'amount', 'status']), 201);
    }

    public function tickets(Request $request): JsonResponse
    {
        return response()->json(Ticket::query()->where('assigned_to', $this->staff($request)->id)->active()->orderBy('sla_due_at')->orderBy('id')
            ->with('subscriber:id,code,name,address')->paginate(20, ['id', 'subscriber_id', 'number', 'subject', 'description', 'status', 'sla_due_at']));
    }

    public function progress(ProgressRequest $request, Ticket $ticket, TicketService $tickets): JsonResponse
    {
        abort_unless($ticket->assigned_to === $this->staff($request)->id, 404);
        abort_unless($ticket->isActive(), 422);
        $request->validate(['status' => ['required', Rule::in(TechnicianController::FIELD_STATUSES)]]);
        $tickets->progress($ticket, $request->validated('status'), $request->validated('note'), $request->photos());

        return response()->json($ticket->refresh()->only(['id', 'number', 'status']));
    }
}
