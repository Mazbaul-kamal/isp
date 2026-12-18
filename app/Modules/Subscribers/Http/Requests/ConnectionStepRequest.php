<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Models\User;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One workflow step on a connection request: survey, assign, install, charge or cancel.
 */
class ConnectionStepRequest extends FormRequest
{
    public const STEPS = ['survey', 'assign', 'install', 'charge', 'cancel'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('connections.manage');
    }

    protected function prepareForValidation(): void
    {
        foreach (['connection_charge', 'charge_paid'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Format::toAsciiDigits($this->input($field)) ?: 0]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->route('step')) {
            'survey' => [
                'feasible' => ['required', 'boolean'],
                'survey_note' => [Rule::requiredIf(! $this->boolean('feasible')), 'nullable', 'string', 'max:1000'],
            ],
            'assign' => [
                'technician_id' => ['required', Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)->whereNull('deleted_at')],
                'scheduled_at' => ['required', 'date'],
            ],
            'install' => [
                'installation_note' => ['nullable', 'string', 'max:1000'],
            ],
            'charge' => [
                'connection_charge' => ['required', 'numeric', 'min:0', 'max:999999'],
                'charge_paid' => ['required', 'numeric', 'min:0', 'lte:connection_charge'],
            ],
            'cancel' => [
                'cancel_reason' => ['required', 'string', 'max:255'],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'survey_note' => __('Survey note'),
            'technician_id' => __('Technician'),
            'scheduled_at' => __('Installation time'),
            'connection_charge' => __('Connection charge'),
            'charge_paid' => __('Amount received'),
            'cancel_reason' => __('Reason'),
        ];
    }
}
