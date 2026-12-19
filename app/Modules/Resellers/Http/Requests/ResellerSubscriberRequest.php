<?php

namespace App\Modules\Resellers\Http\Requests;

use App\Modules\Subscribers\Http\Requests\SubscriberRequest;
use App\Modules\Subscribers\Models\Subscriber;

/**
 * The subscriber form as used in the reseller panel: same checks, but the reseller is fixed
 * and office-only fields (discount, reseller) are not accepted.
 */
class ResellerSubscriberRequest extends SubscriberRequest
{
    public function authorize(): bool
    {
        $subscriber = $this->route('subscriber');
        $resellerId = $this->user()?->reseller_id;

        return (bool) $this->user()?->can('reseller.panel') && $resellerId !== null
            && (! $subscriber instanceof Subscriber || $subscriber->reseller_id === $resellerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return collect(parent::rules())->except(['monthly_discount', 'reseller_id'])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function subscriberData(): array
    {
        return [...parent::subscriberData(), 'reseller_id' => $this->user()?->reseller_id];
    }
}
