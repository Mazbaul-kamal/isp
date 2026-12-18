<?php

namespace App\Modules\Billing\Http\Requests;

use App\Modules\Billing\Models\SubscriberCharge;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('billing.charges');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace(',', '', Format::toAsciiDigits($this->input('amount')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(SubscriberCharge::TYPES))],
            'description' => ['required', 'string', 'max:190'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['type' => __('Type'), 'description' => __('Description'), 'amount' => __('Amount')];
    }
}
