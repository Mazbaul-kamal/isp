<?php

namespace App\Modules\Subscribers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Http\Requests\PackageChangeRequest;
use App\Modules\Subscribers\Http\Requests\ShiftRequest;
use App\Modules\Subscribers\Http\Requests\SubscriberStatusRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberNetworkService;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Status, package change, shifting, router sync and documents for one subscriber.
 */
class SubscriberActionController extends Controller
{
    public function __construct(private SubscriberService $subscribers, private SubscriberNetworkService $network) {}

    public function status(SubscriberStatusRequest $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->subscribers->changeStatus(
                $subscriber,
                $data['status'],
                $data['reason'] ?? null,
                isset($data['suspended_until']) ? Carbon::parse($data['suspended_until']) : null,
            );
        } catch (InvalidArgumentException $e) {
            return $this->failed($request, $e->getMessage());
        }

        return $this->done($request, __('Status changed to :status.', ['status' => __(Subscriber::STATUSES[$data['status']])]), route('subscribers.show', $subscriber));
    }

    public function statusForm(Request $request, Subscriber $subscriber): View
    {
        Gate::authorize('subscribers.status');
        $status = (string) $request->query('status');
        abort_unless(in_array($status, SubscriberService::TRANSITIONS[$subscriber->status] ?? [], true) && $status !== Subscriber::STATUS_EXPIRED, 404);

        return view('subscribers.actions.status', ['subscriber' => $subscriber, 'status' => $status]);
    }

    public function packageForm(Subscriber $subscriber): View
    {
        Gate::authorize('subscribers.package');

        return view('subscribers.actions.package', [
            'subscriber' => $subscriber->load('package'),
            'packages' => Package::query()->active()->whereKeyNot($subscriber->package_id ?? 0)->orderBy('price')->get(),
        ]);
    }

    public function quote(Request $request, Subscriber $subscriber): JsonResponse
    {
        Gate::authorize('subscribers.package');
        $package = Package::query()->active()->findOrFail($request->integer('package_id'));
        $quote = $this->subscribers->prorata($subscriber->load('package'), $package);

        return response()->json([
            'days' => $quote['days'],
            'amount' => $quote['amount'],
            'label' => $quote['amount'] >= 0
                ? __(':amount will be added to the next bill for :days days left.', ['amount' => Format::money(abs($quote['amount'])), 'days' => Format::number($quote['days'])])
                : __(':amount will be credited on the next bill for :days days left.', ['amount' => Format::money(abs($quote['amount'])), 'days' => Format::number($quote['days'])]),
        ]);
    }

    public function package(PackageChangeRequest $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $package = Package::query()->findOrFail($request->integer('package_id'));
        $this->subscribers->changePackage($subscriber->load('package'), $package, $request->validated('note'));

        return $this->done($request, __('Package changed to :package.', ['package' => $package->localName()]), route('subscribers.show', $subscriber));
    }

    public function shiftForm(Subscriber $subscriber): View
    {
        Gate::authorize('subscribers.update');

        return view('subscribers.actions.shift', [
            'subscriber' => $subscriber,
            'zones' => Zone::treeOptions(),
            'routers' => Router::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'nodes' => NetworkNode::query()->orderBy('type')->orderBy('name')->get()->mapWithKeys(fn (NetworkNode $n) => [$n->id => $n->label()])->all(),
        ]);
    }

    public function shift(ShiftRequest $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        $this->subscribers->shift($subscriber->load('package', 'router'), $request->validated());

        return $this->done($request, __('Connection shifted to the new address.'), route('subscribers.show', $subscriber));
    }

    public function sync(Request $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.sync');

        if ($this->network->push($subscriber->load('package', 'router')) === null) {
            return $this->failed($request, __('This subscriber has no router account to sync. Set a router and PPPoE username first, and activate the connection.'));
        }

        return $this->done($request, __('Sent to the router. The result shows in the sync log.'));
    }

    public function disconnect(Request $request, Subscriber $subscriber): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.sync');

        if ($this->network->disconnect($subscriber->load('package', 'router')) === null) {
            return $this->failed($request, __('This subscriber has no router account.'));
        }

        return $this->done($request, __('The session will be disconnected. The modem reconnects on its own.'));
    }

    public function media(Subscriber $subscriber, Media $media): BinaryFileResponse
    {
        abort_unless($media->model_type === $subscriber->getMorphClass() && (int) $media->model_id === $subscriber->id, 404);
        Gate::authorize($media->collection_name === 'photo' ? 'subscribers.view' : 'subscribers.kyc');

        return response()->file($media->getPath(), [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="'.addslashes($media->file_name).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroyMedia(Request $request, Subscriber $subscriber, Media $media): JsonResponse|RedirectResponse
    {
        Gate::authorize('subscribers.update');
        abort_unless($media->model_type === $subscriber->getMorphClass() && (int) $media->model_id === $subscriber->id, 404);

        activity('subscribers')->performedOn($subscriber)->causedBy($request->user())
            ->withProperties(['file' => $media->file_name, 'collection' => $media->collection_name])->log('Document removed');
        $media->delete();

        return $this->done($request, __('Document removed.'));
    }
}
