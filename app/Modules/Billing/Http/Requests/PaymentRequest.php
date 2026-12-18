<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\Payment;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('payments.collect');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace(',', '', Format::toAsciiDigits($this->input('amount')))]);
        }

        if ($this->filled('sender_number')) {
            $this->merge(['sender_number' => BdPhone::normalize($this->input('sender_number'))]);
        }

        if ($this->filled('trx_id')) {
            $this->merge(['trx_id' => strtoupper(trim((string) $this->input('trx_id')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'trx_id' => [
                'nullable', 'required_if:method,bkash,nagad,rocket', 'string', 'max:60',
                Rule::unique('payments', 'trx_id')->where('method', $this->input('method'))->where(fn ($q) => $q->where('status', '!=', Payment::STATUS_VOID)),
            ],
            'sender_number' => ['nullable', new BdPhone],
            'collected_at' => ['nullable', 'date', 'before_or_equal:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'trx_id.unique' => __('This transaction ID has already been used.'),
            'trx_id.required_if' => __('Enter the transaction ID of the bKash, Nagad or Rocket payment.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => __('Amount'),
            'method' => __('Method'),
            'trx_id' => __('Transaction ID'),
            'sender_number' => __('Sender number'),
            'collected_at' => __('Received at'),
        ];
    }
}
