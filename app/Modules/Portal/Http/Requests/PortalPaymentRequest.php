<?php

namespace App\Modules\Portal\Http\Requests;

use App\Modules\Billing\Models\Payment;
use App\Modules\Portal\Http\Controllers\PortalBillingController;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A customer's bKash / Nagad / Rocket payment, sent for the office to verify.
 */
class PortalPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'amount' => is_string($this->input('amount')) ? Format::toAsciiDigits(trim($this->input('amount'))) : null,
            'trx_id' => $this->filled('trx_id') ? strtoupper(preg_replace('/\s+/', '', (string) $this->input('trx_id')) ?? '') : null,
            'sender_number' => $this->filled('sender_number') ? BdPhone::normalize((string) $this->input('sender_number')) : null,
        ], fn (mixed $v): bool => $v !== null));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in(array_keys(PortalBillingController::wallets()))],
            'amount' => ['required', 'numeric', 'min:10', 'max:200000'],
            'trx_id' => [
                'required', 'string', 'min:6', 'max:30', 'alpha_num',
                Rule::unique('payments', 'trx_id')->where('method', $this->input('method'))->where(fn ($q) => $q->where('status', '!=', Payment::STATUS_VOID)),
            ],
            'sender_number' => ['required', new BdPhone],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['trx_id.unique' => __('This transaction ID has already been submitted.')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['method' => __('Paid with'), 'amount' => __('Amount'), 'trx_id' => __('Transaction ID'), 'sender_number' => __('Sent from number')];
    }
}
