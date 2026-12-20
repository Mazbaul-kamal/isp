<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Modules\Accounts\Models\Account;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('accounts.manage');
    }

    protected function prepareForValidation(): void
    {
        $value = $this->input('opening_balance');
        if (is_string($value)) {
            $this->merge(['opening_balance' => Format::toAsciiDigits($value)]);
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $book = $this->route('book');
        $mapped = $book instanceof Account && $book->method !== null;

        return [
            'name' => [Rule::excludeIf($mapped), 'required', 'string', 'max:100', Rule::unique('accounts', 'name')->ignore($book instanceof Account ? $book->id : null)],
            'type' => [Rule::excludeIf($book instanceof Account), 'required', 'in:cash,bank,wallet'],
            'opening_balance' => ['required', 'decimal:0,2', 'between:-9999999999.99,9999999999.99'],
        ];
    }
}
