<?php

namespace App\Modules\Resellers\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustRequest extends FormRequest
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
            'direction' => ['required', Rule::in(['add', 'deduct'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'note' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Signed amount: deductions are negative.
     */
    public function signedAmount(): float
    {
        return ($this->input('direction') === 'deduct' ? -1 : 1) * (float) $this->input('amount');
    }
}
