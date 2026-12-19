<?php

namespace App\Modules\Resellers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Resellers\DataTables\ResellerDataTable;
use App\Modules\Resellers\DataTables\ResellerTransactionDataTable;
use App\Modules\Resellers\Http\Requests\AdjustRequest;
use App\Modules\Resellers\Http\Requests\PriceRequest;
use App\Modules\Resellers\Http\Requests\RechargeRequest;
use App\Modules\Resellers\Http\Requests\ResellerRequest;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Modules\Resellers\Services\ResellerService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Support\Pdf\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Office side of resellers: accounts, prices, recharges and statements.
 */
class ResellerController extends Controller
{
    public function __construct(private ResellerService $resellers) {}

    public function index(Request $request, ResellerDataTable $table): Response|View
    {
        Gate::authorize('resellers.view');

        return $table->respond($request) ?? view('resellers.index', [
            'table' => $table,
            'stats' => Reseller::query()->toBase()->whereNull('deleted_at')
                ->selectRaw('count(*) as total')
                ->selectRaw("sum(case when status = 'active' then 1 else 0 end) as active")
                ->selectRaw('coalesce(sum(balance), 0) as balance')
                ->first(),
            'subscriberCount' => Subscriber::query()->whereNotNull('reseller_id')->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('resellers.manage');

        return view('resellers.form', ['reseller' => new Reseller(['commission_rate' => 20, 'credit_limit' => 0, 'auto_renew' => true, 'status' => Reseller::STATUS_ACTIVE])]);
    }

    public function store(ResellerRequest $request): RedirectResponse
    {
        $reseller = $this->resellers->create($request->resellerData());

        return redirect()->route('resellers.show', $reseller)->with('success', __('Reseller :name added.', ['name' => $reseller->name]));
    }

    public function show(Request $request, Reseller $reseller, ResellerTransactionDataTable $table): Response|View
    {
        Gate::authorize('resellers.view');

        if ($response = $table->forReseller($reseller)->respond($request)) {
            return $response;
        }

        $reseller->load('users:id,name,email,phone,status,reseller_id,last_login_at');
        $counts = Subscriber::query()->toBase()->where('reseller_id', $reseller->id)->whereNull('deleted_at')
            ->selectRaw('count(*) as total')
            ->selectRaw("sum(case when status = 'active' then 1 else 0 end) as active")
            ->selectRaw("sum(case when status = 'expired' then 1 else 0 end) as expired")
            ->first();

        return view('resellers.show', [
            'reseller' => $reseller,
            'table' => $table,
            'counts' => $counts,
            'month' => $this->resellers->summary($reseller, now()->startOfMonth(), now()),
            'prices' => $this->resellers->priceList($reseller),
        ]);
    }

    public function edit(Reseller $reseller): View
    {
        Gate::authorize('resellers.manage');

        return view('resellers.form', ['reseller' => $reseller]);
    }

    public function update(ResellerRequest $request, Reseller $reseller): RedirectResponse
    {
        $this->resellers->update($reseller, $request->resellerData());

        return redirect()->route('resellers.show', $reseller)->with('success', __('Changes saved.'));
    }

    public function destroy(Reseller $reseller): RedirectResponse
    {
        Gate::authorize('resellers.manage');
        $this->resellers->delete($reseller);

        return redirect()->route('resellers.index')->with('success', __(':name has been deleted.', ['name' => $reseller->name]));
    }

    public function rechargeForm(Reseller $reseller): View
    {
        Gate::authorize('resellers.recharge');

        return view('resellers.recharge', ['reseller' => $reseller]);
    }

    public function recharge(RechargeRequest $request, Reseller $reseller): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $line = $this->resellers->recharge($reseller, $data['amount'], $data['method'], $data['reference'] ?? null, $data['note'] ?? null);

        return $this->done($request, __('Recharged :amount. New balance :balance.', [
            'amount' => bdt($line->amount),
            'balance' => bdt($line->balance_after),
        ]), route('resellers.show', $reseller));
    }

    public function adjustForm(Reseller $reseller): View
    {
        Gate::authorize('resellers.recharge');

        return view('resellers.adjust', ['reseller' => $reseller]);
    }

    public function adjust(AdjustRequest $request, Reseller $reseller): JsonResponse|RedirectResponse
    {
        try {
            $line = $this->resellers->adjust($reseller, $request->signedAmount(), (string) $request->validated('note'));
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Balance adjusted. New balance :balance.', ['balance' => bdt($line->balance_after)]), route('resellers.show', $reseller));
    }

    public function prices(Reseller $reseller): View
    {
        Gate::authorize('resellers.manage');

        return view('resellers.prices', [
            'reseller' => $reseller,
            'prices' => $this->resellers->priceList($reseller),
            'custom' => $reseller->prices()->get()->keyBy('package_id'),
        ]);
    }

    public function savePrices(PriceRequest $request, Reseller $reseller): RedirectResponse
    {
        /** @var array<int|string, array{wholesale_price?: string|null, retail_price?: string|null}> $prices */
        $prices = $request->validated('prices', []);
        $this->resellers->savePrices($reseller, $prices);

        return redirect()->route('resellers.show', $reseller)->with('success', __('Package prices saved.'));
    }

    public function statementPdf(Request $request, Reseller $reseller, PdfService $pdf): Response
    {
        Gate::authorize('resellers.view');

        return $this->statementDocument($request, $reseller, $pdf);
    }

    /**
     * Statement PDF for a date range (default: this month). Shared with the reseller panel.
     */
    public static function statementDocument(Request $request, Reseller $reseller, PdfService $pdf): Response
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = $request->filled('from') ? Carbon::parse((string) $request->input('from')) : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse((string) $request->input('to')) : now();

        return $pdf->inline('resellers.statement-pdf', [
            'reseller' => $reseller,
            'from' => $from,
            'to' => $to,
            'summary' => app(ResellerService::class)->summary($reseller, $from, $to),
            'lines' => ResellerTransaction::query()->where('reseller_id', $reseller->id)
                ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
                ->orderBy('id')->get(),
            'title' => __('Reseller statement').' '.$reseller->code,
        ], 'statement-'.$reseller->code.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }
}
