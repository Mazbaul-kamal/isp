<?php

namespace App\Modules\Resellers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\Upazila;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Resellers\DataTables\ResellerSubscriberDataTable;
use App\Modules\Resellers\DataTables\ResellerTransactionDataTable;
use App\Modules\Resellers\Http\Requests\ResellerSubscriberRequest;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Services\ResellerService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Support\Pdf\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The reseller's own panel. Every query is limited to the signed-in reseller (set by the reseller middleware).
 */
class PanelController extends Controller
{
    public function __construct(private ResellerService $resellers, private SubscriberService $subscribers) {}

    public function home(Request $request): View
    {
        $reseller = $this->reseller($request);
        $base = Subscriber::query()->where('reseller_id', $reseller->id);

        return view('reseller-panel.home', [
            'reseller' => $reseller,
            'counts' => (clone $base)->toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw("sum(case when status = 'active' then 1 else 0 end) as active")
                ->selectRaw("sum(case when status = 'expired' then 1 else 0 end) as expired")
                ->selectRaw("sum(case when status = 'pending' then 1 else 0 end) as pending")
                ->first(),
            'due' => (float) Invoice::query()->open()->whereIn('subscriber_id', (clone $base)->select('id'))->sum('due'),
            'expiring' => (clone $base)->where('status', Subscriber::STATUS_ACTIVE)
                ->whereBetween('expires_at', [today(), today()->addDays(7)])
                ->with('package:id,name,name_bn')->orderBy('expires_at')->limit(8)->get(),
            'month' => $this->resellers->summary($reseller, now()->startOfMonth(), now()),
            'recent' => $reseller->transactions()->latest('id')->limit(6)->get(),
        ]);
    }

    public function subscribers(Request $request, ResellerSubscriberDataTable $table): Response|View
    {
        $table->forReseller($this->reseller($request));

        return $table->respond($request) ?? view('reseller-panel.subscribers', ['table' => $table]);
    }

    public function create(Request $request): View
    {
        $subscriber = new Subscriber(['connection_date' => today()]);

        return view('subscribers.form', ['subscriber' => $subscriber, 'connection' => null, 'panel' => true, ...$this->formData()]);
    }

    public function store(ResellerSubscriberRequest $request): RedirectResponse
    {
        $subscriber = $this->subscribers->create($request->subscriberData(), $request->uploads());

        return redirect()->route('reseller.subscribers.show', $subscriber)->with('success', __('Subscriber :code added.', ['code' => $subscriber->code]));
    }

    public function show(Request $request, Subscriber $subscriber): View
    {
        $reseller = $this->reseller($request);
        $this->ensureOwn($reseller, $subscriber);
        $subscriber->load(['zone', 'package', 'router:id,name']);

        return view('reseller-panel.subscriber', [
            'reseller' => $reseller,
            'subscriber' => $subscriber,
            'quote' => $this->resellers->quote($reseller, $subscriber),
            'invoices' => $subscriber->invoices()->latest('period_from')->limit(12)->get(),
            'payments' => $subscriber->payments()->latest('collected_at')->limit(10)->get(),
        ]);
    }

    public function edit(Request $request, Subscriber $subscriber): View
    {
        $this->ensureOwn($this->reseller($request), $subscriber);

        return view('subscribers.form', ['subscriber' => $subscriber, 'connection' => null, 'panel' => true, ...$this->formData()]);
    }

    public function update(ResellerSubscriberRequest $request, Subscriber $subscriber): RedirectResponse
    {
        $this->subscribers->update($subscriber, $request->subscriberData(), $request->uploads());

        return redirect()->route('reseller.subscribers.show', $subscriber)->with('success', __('Changes saved.'));
    }

    public function activate(Request $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $this->ensureOwn($this->reseller($request), $subscriber);

        if ($subscriber->status !== Subscriber::STATUS_PENDING) {
            return $this->failed($request, __('Only pending subscribers can be activated here.'));
        }

        if (! $subscriber->router_id) {
            return $this->failed($request, __('Choose a router for this subscriber first (Edit).'));
        }

        $this->subscribers->changeStatus($subscriber, Subscriber::STATUS_ACTIVE, __('Activated by reseller'));

        return $this->done($request, __(':name is now active.', ['name' => $subscriber->name]), route('reseller.subscribers.show', $subscriber));
    }

    public function renewForm(Request $request, Subscriber $subscriber): View
    {
        $reseller = $this->reseller($request);
        $this->ensureOwn($reseller, $subscriber);

        return view('reseller-panel.renew', [
            'reseller' => $reseller,
            'subscriber' => $subscriber,
            'quote' => $this->resellers->quote($reseller, $subscriber),
        ]);
    }

    public function renew(Request $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $reseller = $this->reseller($request);
        $this->ensureOwn($reseller, $subscriber);

        try {
            $payment = $this->resellers->renew($reseller, $subscriber, $request->user());
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __(':name renewed (:receipt). Your balance is now :balance.', [
            'name' => $subscriber->name,
            'receipt' => $payment->receipt_no,
            'balance' => bdt($reseller->refresh()->balance),
        ]), route('reseller.subscribers.show', $subscriber));
    }

    public function prices(Request $request): View
    {
        $reseller = $this->reseller($request);

        return view('reseller-panel.prices', ['reseller' => $reseller, 'prices' => $this->resellers->priceList($reseller)]);
    }

    public function statement(Request $request, ResellerTransactionDataTable $table): Response|View
    {
        $reseller = $this->reseller($request);
        $table->forReseller($reseller);

        return $table->respond($request) ?? view('reseller-panel.statement', [
            'reseller' => $reseller,
            'table' => $table,
            'month' => $this->resellers->summary($reseller, now()->startOfMonth(), now()),
        ]);
    }

    public function statementPdf(Request $request, PdfService $pdf): Response
    {
        return ResellerController::statementDocument($request, $this->reseller($request), $pdf);
    }

    private function reseller(Request $request): Reseller
    {
        $reseller = $request->attributes->get('reseller');
        abort_unless($reseller instanceof Reseller, 403);

        return $reseller;
    }

    private function ensureOwn(Reseller $reseller, Subscriber $subscriber): void
    {
        abort_unless($subscriber->reseller_id === $reseller->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'zones' => Zone::treeOptions(),
            'packages' => Package::query()->active()->orderBy('sort_order')->orderBy('price')->get(),
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'nodes' => NetworkNode::query()->orderBy('type')->orderBy('name')->get()->mapWithKeys(fn (NetworkNode $n) => [$n->id => $n->label()])->all(),
            'upazilas' => Upazila::query()->with('district')->orderBy('name')->get()
                ->mapWithKeys(fn (Upazila $u) => [$u->id => $u->localName().', '.$u->district->localName()])->all(),
        ];
    }
}
