<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('accounts.manage');
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('amount');
        if (is_string($value)) {
            $this->merge(['amount' => Format::toAsciiDigits($value)]);
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'type' => ['required', 'in:income,expense,transfer'],
            'destination_id' => ['exclude_unless:type,transfer', 'required', 'integer', 'different:account_id', 'exists:accounts,id'],
            'category' => ['exclude_if:type,transfer', 'required', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'decimal:0,2', 'between:0.01,9999999999.99'],
            'zone_id' => ['nullable', 'integer', Rule::exists('zones', 'id')->withoutTrashed()],
        ];
    }
}
