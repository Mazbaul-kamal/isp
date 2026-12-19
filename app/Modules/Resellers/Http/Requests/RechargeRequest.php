<?php

namespace App\Modules\Resellers\Http\Requests;

use App\Modules\Resellers\Models\ResellerTransaction;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RechargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('resellers.recharge');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace(',', '', Format::toAsciiDigits(trim($this->input('amount'))))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'method' => ['required', Rule::in(array_keys(ResellerTransaction::RECHARGE_METHODS))],
            'reference' => [Rule::requiredIf($this->input('method') !== 'cash'), 'nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reference' => __('Transaction ID / reference')];
    }
}
