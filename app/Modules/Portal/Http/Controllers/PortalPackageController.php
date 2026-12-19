<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Network\Models\Package;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Portal\Services\PackageRequestService;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PortalPackageController extends PortalBaseController
{
    public function __construct(private PackageRequestService $requests) {}

    public function index(SubscriberService $subscribers): View
    {
        $subscriber = $this->subscriber()->load('package');
        $options = $this->requests->canRequest($subscriber) ? $this->requests->options($subscriber) : collect();

        return view('portal.packages', [
            'subscriber' => $subscriber,
            'allowed' => $this->requests->canRequest($subscriber),
            'options' => $options,
            'quotes' => $options->mapWithKeys(fn (Package $p): array => [$p->id => $subscribers->prorata($subscriber, $p)]),
            'pending' => PackageRequest::query()->where('subscriber_id', $subscriber->id)->where('status', PackageRequest::STATUS_PENDING)->with('toPackage')->first(),
            'history' => PackageRequest::query()->where('subscriber_id', $subscriber->id)->where('status', '!=', PackageRequest::STATUS_PENDING)->with('toPackage')->latest('id')->limit(5)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['package_id' => __('Package')]);

        try {
            $this->requests->request($this->subscriber(), Package::query()->findOrFail($data['package_id']), $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('portal.packages')->with('success', __('Request sent. We will let you know by SMS.'));
    }

    public function cancel(PackageRequest $packageRequest): RedirectResponse
    {
        abort_unless($packageRequest->subscriber_id === $this->subscriber()->id, 404);

        try {
            $this->requests->cancel($packageRequest);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Request cancelled.'));
    }
}
