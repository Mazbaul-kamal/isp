<?php

namespace App\Modules\Collector\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Http\Requests\PaymentRequest;
use App\Modules\Billing\Models\CollectorSubmission;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingNotifier;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Mobile-first collector app: areas, due list, collect, receipt, cash submission.
 * A collector sees only subscribers in their work areas (all areas when none are set).
 */
class CollectorController extends Controller
{
    public function __construct(private PaymentService $payments, private BillingService $billing) {}

    public function home(Request $request): View
    {
        $user = $this->user($request);
        $zoneIds = $user->workZoneIds();

        $dueByZone = DB::table('invoices')
            ->join('subscribers', 'subscribers.id', '=', 'invoices.subscriber_id')
            ->whereIn('invoices.status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereNull('subscribers.deleted_at')
            ->when($zoneIds !== null, fn ($q) => $q->whereIn('subscribers.zone_id', $zoneIds))
            ->groupBy('subscribers.zone_id')
            ->selectRaw('subscribers.zone_id, COUNT(DISTINCT subscribers.id) as subscribers, SUM(invoices.due) as due')
            ->get()->keyBy('zone_id');

        $zones = Zone::query()->whereKey($dueByZone->keys()->filter())->get()->keyBy('id');

        $today = Payment::query()->where('collected_by', $user->id)->whereDate('collected_at', Carbon::today())
            ->whereIn('status', [Payment::STATUS_VERIFIED, Payment::STATUS_PENDING]);

        return view('collector.home', [
            'cash' => $this->payments->cashInHand($user),
            'todayTotal' => (float) (clone $today)->sum('amount'),
            'todayCount' => (clone $today)->count(),
            'areas' => $dueByZone->map(fn ($row): array => [
                'zone' => $zones[$row->zone_id] ?? null,
                'subscribers' => (int) $row->subscribers,
                'due' => (float) $row->due,
            ])->sortByDesc('due')->values(),
        ]);
    }

    public function dues(Request $request): View
    {
        $user = $this->user($request);
        $search = trim((string) $request->query('q', ''));
        $zone = $request->integer('zone') ? Zone::query()->find($request->integer('zone')) : null;

        $subscribers = $this->visibleSubscribers($user)
            ->with('zone:id,name,name_bn')
            ->withSum(['invoices as due_total' => fn (Builder $q) => $q->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])], 'due')
            ->when($zone, fn (Builder $q) => $q->whereIn('zone_id', [$zone->id, ...$zone->descendantIds()]))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $digits = Format::toAsciiDigits($search);
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$search}%")->orWhere('name_bn', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$digits}%")->orWhere('phone', 'like', "%{$digits}%")->orWhere('pppoe_username', 'like', "%{$search}%"));
            }, fn (Builder $q) => $q->whereHas('invoices', fn (Builder $i) => $i->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])))
            ->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('collector.dues', ['subscribers' => $subscribers, 'zone' => $zone, 'search' => $search]);
    }

    public function subscriber(Request $request, Subscriber $subscriber): View
    {
        $this->authorizeSubscriber($request, $subscriber);
        $outstanding = $this->billing->outstanding($subscriber) / 100;

        return view('collector.subscriber', [
            'subscriber' => $subscriber->load('package', 'zone'),
            'openInvoices' => $subscriber->invoices()->open()->orderBy('period_from')->get(),
            'outstanding' => $outstanding,
            'recent' => $subscriber->payments()->with('collector:id,name')->latest('id')->limit(3)->get(),
            'amount' => $outstanding > 0 ? $outstanding : (float) ($subscriber->package->price ?? 0),
        ]);
    }

    public function collect(PaymentRequest $request, Subscriber $subscriber): RedirectResponse
    {
        $this->authorizeSubscriber($request, $subscriber);

        try {
            $payment = $this->payments->receive($subscriber->load('package'), $request->validated(), 'collector', $this->user($request));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('collector.payment', $payment)->with('success', $payment->isVerified()
            ? __('Payment :amount received.', ['amount' => Format::money($payment->amount)])
            : __('Payment saved. The office will verify the transaction.'));
    }

    public function payment(Request $request, Payment $payment): View
    {
        $this->authorizePayment($request, $payment);

        return view('collector.payment', [
            'payment' => $payment->load('subscriber', 'invoices'),
            'outstanding' => $payment->subscriber ? $this->billing->outstanding($payment->subscriber) / 100 : 0,
        ]);
    }

    public function sms(Request $request, Payment $payment, BillingNotifier $notifier): RedirectResponse
    {
        $this->authorizePayment($request, $payment);

        if (! $payment->isVerified() || ! $notifier->payment($payment, $this->billing->outstanding($payment->subscriber))) {
            return back()->with('error', __('SMS could not be sent. Check the subscriber\'s mobile number and the SMS settings.'));
        }

        return back()->with('success', __('Receipt SMS sent.'));
    }

    public function collections(Request $request): View
    {
        $user = $this->user($request);
        $date = $request->date('date') ?? Carbon::today();

        return view('collector.collections', [
            'date' => $date,
            'payments' => Payment::query()->where('collected_by', $user->id)->whereDate('collected_at', $date)
                ->with('subscriber:id,code,name')->latest('collected_at')->get(),
            'cash' => $this->payments->cashInHand($user),
            'submissions' => CollectorSubmission::query()->where('collector_id', $user->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $submission = $this->payments->submit($this->user($request), $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('collector.collections')->with('success', __('Cash :amount submitted (:number). Hand it to the office.', [
            'amount' => Format::money($submission->amount),
            'number' => $submission->number,
        ]));
    }

    public function manifest(): Response
    {
        $name = (string) setting('general.company_name');

        return response((string) json_encode([
            'name' => $name.' · '.__('Collector'),
            'short_name' => __('Collector'),
            'start_url' => route('collector.home', absolute: false),
            'scope' => '/collector/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => '#0B7A5A',
            'lang' => app()->getLocale(),
            'icons' => [
                ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, ['Content-Type' => 'application/manifest+json']);
    }

    public function serviceWorker(): Response
    {
        return response(view('collector.sw', ['offline' => route('collector.offline', absolute: false)])->render(), 200, [
            'Content-Type' => 'application/javascript',
            'Service-Worker-Allowed' => '/collector/',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function offline(): View
    {
        return view('collector.offline');
    }

    /**
     * @return Builder<Subscriber>
     */
    private function visibleSubscribers(User $user): Builder
    {
        $zoneIds = $user->workZoneIds();

        return Subscriber::query()->when($zoneIds !== null, fn (Builder $q) => $q->whereIn('zone_id', $zoneIds));
    }

    private function authorizeSubscriber(Request $request, Subscriber $subscriber): void
    {
        abort_unless($this->visibleSubscribers($this->user($request))->whereKey($subscriber->id)->exists(), 404);
    }

    private function authorizePayment(Request $request, Payment $payment): void
    {
        abort_unless($payment->collected_by === $this->user($request)->id, 404);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
