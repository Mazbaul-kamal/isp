<?php

namespace App\Modules\Resellers\Http\Requests;

use App\Modules\Resellers\Models\Reseller;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ResellerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('resellers.manage');
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'phone' => BdPhone::normalize($this->input('phone')) ?? $this->input('phone'),
            'login_phone' => BdPhone::normalize($this->input('login_phone')) ?? $this->input('login_phone'),
            'auto_renew' => $this->boolean('auto_renew'),
        ];

        foreach (['credit_limit', 'commission_rate'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = str_replace(',', '', Format::toAsciiDigits(trim($this->input($field))));
            }
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $withLogin = $this->filled('login_email');

        return [
            'name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', new BdPhone],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'auto_renew' => ['boolean'],
            'status' => ['required', Rule::in(array_keys(Reseller::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
            'login_email' => ['nullable', 'email', 'max:120', Rule::unique('users', 'email')],
            'login_phone' => ['nullable', new BdPhone, Rule::unique('users', 'phone')],
            'login_password' => [Rule::requiredIf($withLogin), 'nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resellerData(): array
    {
        $data = $this->validated();
        $data['credit_limit'] ??= 0;

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'commission_rate' => __('Commission rate'),
            'credit_limit' => __('Credit limit'),
            'login_email' => __('Login email'),
            'login_phone' => __('Login mobile'),
            'login_password' => __('Password'),
        ];
    }
}
