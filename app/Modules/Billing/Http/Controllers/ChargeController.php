<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Http\Requests\ChargeRequest;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * One-off charges that are added to the subscriber's next invoice.
 */
class ChargeController extends Controller
{
    public function create(Subscriber $subscriber): View
    {
        Gate::authorize('billing.charges');

        return view('billing.charges.create', ['subscriber' => $subscriber]);
    }

    public function store(ChargeRequest $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $subscriber->charges()->create([...$request->validated(), 'created_by' => $request->user()?->id]);

        return $this->done($request, __('Charge added. It will be on the next bill.'), route('subscribers.show', [$subscriber, 'tab' => 'billing']));
    }

    public function destroy(Request $request, SubscriberCharge $charge): JsonResponse|RedirectResponse
    {
        Gate::authorize('billing.charges');

        if ($charge->invoice_id !== null) {
            return $this->failed($request, __('This charge is already on a bill. Cancel the bill instead.'));
        }

        $charge->delete();

        return $this->done($request, __('Charge removed.'));
    }
}
