<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('payroll.manage');
    }

    protected function prepareForValidation(): void
    {
        foreach (['salary', 'commission_rate'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Format::toAsciiDigits($this->input($field))]);
            }
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'user_id' => [Rule::excludeIf($this->route('employee') !== null), 'required', 'integer', Rule::exists('users', 'id')->whereNull('reseller_id')->withoutTrashed(), Rule::unique('employees', 'user_id')],
            'designation' => ['required', 'string', 'max:100'],
            'join_date' => ['required', 'date_format:Y-m-d'],
            'salary' => ['required', 'decimal:0,2', 'between:0,9999999999.99'],
            'commission_rate' => ['required', 'decimal:0,2', 'between:0,100'],
            'zone_id' => ['nullable', 'integer', Rule::exists('zones', 'id')->withoutTrashed()],
        ];
    }
}
