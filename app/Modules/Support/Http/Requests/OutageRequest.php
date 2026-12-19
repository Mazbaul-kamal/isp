<?php

namespace App\Modules\Support\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OutageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('outages.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['send_sms' => $this->boolean('send_sms')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:300'],
            'zones' => ['required', 'array', 'min:1'],
            'zones.*' => ['integer', 'exists:zones,id'],
            'starts_at' => ['required', 'date'],
            'expected_end_at' => ['nullable', 'date', 'after:starts_at'],
            'send_sms' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['zones' => __('Zones'), 'expected_end_at' => __('Expected fix time'), 'starts_at' => __('Started')];
    }
}
