<?php

namespace App\Modules\Mobile\Http\Controllers;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Portal\Http\Controllers\PortalBillingController;
use App\Modules\Portal\Http\Controllers\PortalTicketController;
use App\Modules\Portal\Http\Requests\PortalPaymentRequest;
use App\Modules\Portal\Notifications\PortalRequestReceived;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Services\TicketService;
use App\Support\Format;
use App\Support\Pdf\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class CustomerController
{
    private function customer(Request $request): Subscriber
    {
        $customer = $request->user();
        abort_unless($customer instanceof Subscriber, 403);

        return $customer;
    }

    public function home(Request $request, BillingService $billing, PortalOtpService $otp, ModuleRegistry $modules): JsonResponse
    {
        $s = $this->customer($request);

        return response()->json(['id' => $s->id, 'name' => $s->name, 'code' => $s->code, 'status' => $s->status,
            'package' => $s->package?->localName(), 'expiry' => $s->expires_at?->toDateString(), 'due' => $billing->outstanding($s) / 100,
            'wallets' => PortalBillingController::wallets(), 'support' => $modules->isEnabled('support'),
            'accounts' => $otp->accounts($s->phone)->map->only(['id', 'code', 'name'])->values(),
            'push' => filled(config('services.mobile_push.project'))]);
    }

    public function invoices(Request $request): JsonResponse
    {
        return response()->json($this->customer($request)->invoices()->where('status', '!=', 'void')->latest('period_from')->latest('id')
            ->paginate(20, ['id', 'number', 'due_date', 'total', 'due', 'status']));
    }

    public function pdf(Request $request, Invoice $invoice, PdfService $pdf): Response
    {
        abort_unless($invoice->subscriber_id === $this->customer($request)->id && $invoice->status !== 'void', 404);
        $invoice->load(['subscriber.package', 'subscriber.zone', 'items', 'payments']);

        return $pdf->inline('billing.invoices.pdf', ['invoice' => $invoice, 'title' => __('Invoice').' '.$invoice->number,
            'previousDue' => (float) $this->customer($request)->invoices()->open()->where('period_from', '<', $invoice->period_from)->sum('due')], $invoice->number.'.pdf');
    }

    public function payments(Request $request): JsonResponse
    {
        return response()->json($this->customer($request)->payments()->where('status', '!=', 'void')->latest('id')->paginate(20, ['id', 'receipt_no', 'method', 'amount', 'status']));
    }

    public function pay(PortalPaymentRequest $request, PaymentService $payments): JsonResponse
    {
        $s = $this->customer($request);
        $p = $payments->receive($s, $request->validated() + ['note' => __('Submitted from the self-care portal')], 'portal');
        Notification::send(User::permission('payments.verify')->active()->get(), new PortalRequestReceived(
            __('Payment to verify: :amount', ['amount' => Format::money($p->amount)]), $s->code.' · '.$p->trx_id, route('payments.verification'), 'phone'));

        return response()->json($p->only(['id', 'receipt_no', 'status', 'amount']), 201);
    }

    public function tickets(Request $request): JsonResponse
    {
        return response()->json($this->customer($request)->tickets()->latest('id')->paginate(20, ['id', 'number', 'subject', 'status']));
    }

    public function categories(): JsonResponse
    {
        return response()->json(TicketCategory::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->localName()]));
    }

    public function createTicket(Request $request, TicketService $tickets): JsonResponse
    {
        $data = $request->validate(['category_id' => ['required', Rule::exists('ticket_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'subject' => 'required|string|max:160', 'description' => 'nullable|string|max:2000']);
        $s = $this->customer($request);

        return DB::transaction(function () use ($s, $data, $tickets): JsonResponse {
            Subscriber::query()->whereKey($s->id)->lockForUpdate()->firstOrFail();
            abort_if($s->tickets()->active()->count() >= PortalTicketController::MAX_OPEN, 422, __('You already have :count open complaints. We will contact you soon.', ['count' => PortalTicketController::MAX_OPEN]));
            $ticket = $tickets->create($data + ['subscriber_id' => $s->id, 'channel' => 'portal', 'priority' => 'normal']);

            return response()->json($ticket->only(['id', 'number', 'subject', 'status']), 201);
        });
    }

    public function ticket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($ticket->subscriber_id === $this->customer($request)->id, 404);

        return response()->json($ticket->only(['id', 'number', 'subject', 'status', 'description']) + [
            'replies' => $ticket->updates()->whereIn('type', PortalTicketController::PUBLIC_TYPES)->orderBy('id')->get(['type', 'status_to', 'note'])->map(fn ($u) => [
                'type' => $u->type, 'status' => $u->status_to, 'note' => $u->type === 'customer' ? $u->note : null])]);
    }

    public function reply(Request $request, Ticket $ticket, TicketService $tickets): JsonResponse
    {
        abort_unless($ticket->subscriber_id === $this->customer($request)->id, 404);
        abort_unless($ticket->isActive(), 422, __('This complaint is closed. Please open a new one.'));
        $data = $request->validate(['note' => 'required|string|max:1000']);
        $tickets->customerReply($ticket, $data['note']);

        return response()->json(['saved' => true]);
    }

    public function device(Request $request): JsonResponse
    {
        $data = $request->validate(['registration' => 'required|string|max:4096', 'locale' => 'required|in:bn,en']);
        $session = $this->customer($request)->currentAccessToken()->getKey();
        DB::transaction(function () use ($data, $session): void {
            $hash = hash('sha256', $data['registration']);
            DB::table('mobile_push_devices')->where('session_id', $session)->delete();
            DB::table('mobile_push_devices')->upsert([['token_hash' => $hash, 'session_id' => $session,
                'registration' => Crypt::encryptString($data['registration']), 'locale' => $data['locale']]], ['token_hash'], ['registration', 'session_id', 'locale']);
        });

        return response()->json(['registered' => true]);
    }
}
