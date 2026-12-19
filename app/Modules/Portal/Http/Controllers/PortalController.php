<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Network\Models\Zone;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Outage;
use App\Modules\Support\Models\Ticket;
use App\Support\Pwa\FieldPwa;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PortalController extends PortalBaseController
{
    public function home(BillingService $billing, ModuleRegistry $modules): View
    {
        $subscriber = $this->subscriber()->load(['package', 'zone']);

        return view('portal.home', [
            'subscriber' => $subscriber,
            'outstanding' => $billing->outstanding($subscriber) / 100,
            'openInvoices' => $subscriber->invoices()->open()->orderBy('due_date')->limit(3)->get(),
            'pendingPayments' => $subscriber->payments()->where('status', Payment::STATUS_PENDING)->latest('id')->get(),
            'outages' => $modules->isEnabled('support') ? $this->outages($subscriber) : collect(),
            'openTickets' => $modules->isEnabled('support') ? $subscriber->tickets()->whereIn('status', Ticket::ACTIVE_STATUSES)->latest('id')->limit(3)->get() : collect(),
            'packageRequest' => PackageRequest::query()->where('subscriber_id', $subscriber->id)->where('status', PackageRequest::STATUS_PENDING)->with('toPackage')->first(),
        ]);
    }

    public function account(Request $request): View
    {
        $subscriber = $this->subscriber()->load(['package', 'zone']);
        $phone = $request->session()->get('portal.phone');

        return view('portal.account', [
            'subscriber' => $subscriber,
            'otherAccounts' => is_string($phone) ? app(PortalOtpService::class)->accounts($phone)->where('id', '!=', $subscriber->id) : collect(),
        ]);
    }

    public function manifest(): Response
    {
        return FieldPwa::manifest(__('My internet'), 'portal.home', '/portal/');
    }

    public function serviceWorker(): Response
    {
        return FieldPwa::serviceWorker('portal', 'portal.offline', '/portal/');
    }

    public function offline(): View
    {
        return view('portal.offline');
    }

    /**
     * Ongoing outages in the subscriber's zone or any zone above it.
     *
     * @return Collection<int, Outage>
     */
    private function outages(Subscriber $subscriber): Collection
    {
        $zoneIds = [];
        $zone = $subscriber->zone;

        while ($zone instanceof Zone && ! in_array($zone->id, $zoneIds, true)) {
            $zoneIds[] = $zone->id;
            $zone = $zone->parent_id ? Zone::query()->find($zone->parent_id) : null;
        }

        if ($zoneIds === []) {
            return collect();
        }

        return Outage::query()->active()->whereHas('zones', fn ($q) => $q->whereIn('zones.id', $zoneIds))->latest('starts_at')->get();
    }
}
