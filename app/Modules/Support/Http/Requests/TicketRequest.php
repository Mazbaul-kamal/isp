<?php

namespace App\Modules\Support\Http\Requests;

use App\Models\User;
use App\Modules\Support\Models\Ticket;
use App\Rules\BdPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->ticket() ? 'tickets.update' : 'tickets.create');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('contact_phone')) {
            $this->merge(['contact_phone' => BdPhone::normalize($this->input('contact_phone')) ?? $this->input('contact_phone')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $common = [
            'category_id' => ['required', Rule::exists('ticket_categories', 'id')->whereNull('deleted_at')],
            'subject' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))],
        ];

        if ($this->ticket()) {
            return $common;
        }

        return $common + [
            'subscriber_id' => ['nullable', Rule::exists('subscribers', 'id')->whereNull('deleted_at')],
            'contact_name' => ['required_without:subscriber_id', 'nullable', 'string', 'max:120'],
            'contact_phone' => ['required_without:subscriber_id', 'nullable', new BdPhone],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'channel' => ['required', Rule::in(array_keys(Ticket::CHANNELS))],
            'assigned_to' => [
                'nullable',
                Rule::prohibitedIf(! $this->user()?->can('tickets.assign')),
                Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)->whereNull('deleted_at')->whereNull('reseller_id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subscriber_id' => __('Subscriber'),
            'contact_name' => __('Caller name'),
            'contact_phone' => __('Caller mobile'),
            'category_id' => __('Category'),
            'assigned_to' => __('Assign to'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_name.required_without' => __('Choose a subscriber or write the caller\'s name.'),
            'contact_phone.required_without' => __('Choose a subscriber or write the caller\'s mobile number.'),
        ];
    }

    private function ticket(): ?Ticket
    {
        $ticket = $this->route('ticket');

        return $ticket instanceof Ticket ? $ticket : null;
    }
}
