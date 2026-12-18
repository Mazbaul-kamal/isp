<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('subscribers.update');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('charge'))) {
            $this->merge(['charge' => Format::toAsciiDigits($this->input('charge')) ?: 0]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'address' => ['required', 'string', 'max:500'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'network_node_id' => ['nullable', 'exists:network_nodes,id'],
            'port' => ['nullable', 'string', 'max:20'],
            'router_id' => ['nullable', 'exists:routers,id'],
            'charge' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['address' => __('New address'), 'zone_id' => __('Zone'), 'charge' => __('Shifting charge')];
    }
}
