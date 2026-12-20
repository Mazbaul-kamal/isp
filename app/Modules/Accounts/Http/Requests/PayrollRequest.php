<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class PayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('payroll.manage');
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('deductions');
        if (is_string($value)) {
            $this->merge(['deductions' => Format::toAsciiDigits($value)]);
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'month' => ['required', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')],
            'deductions' => ['required', 'decimal:0,2', 'between:0,9999999999.99'],
        ];
    }
}
