<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelling an invoice or a payment always needs a reason for the audit trail.
 */
class VoidRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->route('payment') instanceof Payment ? 'payments.void' : 'billing.void');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('Reason')];
    }
}
