<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConnectionRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('connections.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => BdPhone::normalize($this->input('phone')) ?? $this->input('phone'),
            'connection_charge' => is_string($this->input('connection_charge')) ? (Format::toAsciiDigits($this->input('connection_charge')) ?: 0) : $this->input('connection_charge', 0),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', new BdPhone],
            'address' => ['required', 'string', 'max:500'],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'package_id' => ['nullable', Rule::exists('packages', 'id')->whereNull('deleted_at')],
            'source' => ['required', Rule::in(array_keys(ConnectionRequest::SOURCES))],
            'connection_charge' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['zone_id' => __('Zone'), 'package_id' => __('Package'), 'connection_charge' => __('Connection charge')];
    }
}
