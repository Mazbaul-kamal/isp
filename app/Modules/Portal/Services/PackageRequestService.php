<?php

namespace App\Modules\Portal\Services;

use App\Models\User;
use App\Modules\Network\Models\Package;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Portal\Notifications\PortalRequestReceived;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Modules\Support\Services\SupportNotifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * Package change requests from the portal. Approval runs the normal package change
 * (pro-rata on the next bill, router profile pushed), so nothing changes until staff agree.
 */
class PackageRequestService
{
    public function __construct(private SubscriberService $subscribers, private SupportNotifier $sms) {}

    /**
     * Packages this subscriber may ask for.
     *
     * @return Collection<int, Package>
     */
    public function options(Subscriber $subscriber): Collection
    {
        return Package::query()->active()->where('show_in_portal', true)
            ->where('connection_type', $subscriber->package->connection_type ?? $subscriber->connection_type)
            ->whereKeyNot((int) $subscriber->package_id)
            ->orderBy('price')->get();
    }

    public function canRequest(Subscriber $subscriber): bool
    {
        return (bool) setting('portal.package_requests')
            && $subscriber->reseller_id === null
            && in_array($subscriber->status, [Subscriber::STATUS_ACTIVE, Subscriber::STATUS_EXPIRED, Subscriber::STATUS_SUSPENDED], true);
    }

    public function request(Subscriber $subscriber, Package $to, ?string $note = null): PackageRequest
    {
        if (! $this->canRequest($subscriber)) {
            throw new InvalidArgumentException(__('Package changes for this connection are handled by the office.'));
        }

        if (! $this->options($subscriber)->contains('id', $to->id)) {
            throw new InvalidArgumentException(__('This package is not available for your connection.'));
        }

        $request = DB::transaction(function () use ($subscriber, $to, $note): PackageRequest {
            Subscriber::query()->whereKey($subscriber->id)->lockForUpdate()->first();

            if (PackageRequest::query()->where('subscriber_id', $subscriber->id)->where('status', PackageRequest::STATUS_PENDING)->exists()) {
                throw new InvalidArgumentException(__('You already have a package request waiting. Cancel it first to ask for another.'));
            }

            return PackageRequest::query()->create([
                'subscriber_id' => $subscriber->id,
                'from_package_id' => $subscriber->package_id,
                'to_package_id' => $to->id,
                'note' => $note,
            ]);
        });

        $staff = User::permission('subscribers.package')->active()->get();
        Notification::send($staff, new PortalRequestReceived(
            __('Package change request from :name', ['name' => $subscriber->name]),
            $subscriber->code.' · '.($subscriber->package->name ?? '—').' → '.$to->name,
            route('package-requests.index'),
            'arrow-up-circle',
        ));

        return $request;
    }

    public function cancel(PackageRequest $request): void
    {
        if (! $request->isPending()) {
            throw new InvalidArgumentException(__('Only waiting requests can be cancelled.'));
        }

        $request->forceFill(['status' => PackageRequest::STATUS_CANCELLED, 'handled_at' => now()])->save();
    }

    public function approve(PackageRequest $request, ?User $by = null): void
    {
        DB::transaction(function () use ($request, $by): void {
            $request = PackageRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (! $request->isPending()) {
                throw new InvalidArgumentException(__('This request was already handled.'));
            }

            $subscriber = $request->subscriber;

            if ($subscriber->package_id !== $request->to_package_id) {
                $this->subscribers->changePackage($subscriber, $request->toPackage, __('Portal request #:id', ['id' => $request->id]));
            }

            $request->forceFill(['status' => PackageRequest::STATUS_APPROVED, 'handled_by' => $by?->id, 'handled_at' => now()])->save();
        });

        $this->notify($request->refresh(), 'approved');
    }

    public function reject(PackageRequest $request, string $reason, ?User $by = null): void
    {
        if (! $request->isPending()) {
            throw new InvalidArgumentException(__('This request was already handled.'));
        }

        $request->forceFill(['status' => PackageRequest::STATUS_REJECTED, 'reject_reason' => $reason, 'handled_by' => $by?->id, 'handled_at' => now()])->save();
        $this->notify($request, 'rejected');
    }

    private function notify(PackageRequest $request, string $event): void
    {
        $subscriber = $request->subscriber;

        if (! setting("portal.sms_package_{$event}") || ! $subscriber->phone) {
            return;
        }

        $this->sms->send($subscriber->phone, $this->sms->render((string) setting("portal.sms_package_{$event}_template"), [
            'name' => $subscriber->name,
            'package' => $request->toPackage->localName(),
            'reason' => (string) $request->reject_reason,
        ]), 'portal.package_'.$event);
    }
}
