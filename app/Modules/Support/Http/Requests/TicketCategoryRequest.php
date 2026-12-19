<?php

namespace App\Modules\Support\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class TicketCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('tickets.categories');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'sla_hours' => is_string($this->input('sla_hours')) ? Format::toAsciiDigits(trim($this->input('sla_hours'))) : $this->input('sla_hours'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'sla_hours' => ['required', 'integer', 'between:1,720'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sla_hours' => __('SLA (hours)')];
    }
}
