<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Modules\Network\Models\Package;
use App\Modules\Subscribers\Models\Subscriber;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can($this->subscriber() ? 'subscribers.update' : 'subscribers.create');
    }

    protected function prepareForValidation(): void
    {
        $data = [
            'phone' => BdPhone::normalize($this->input('phone')) ?? $this->input('phone'),
            'alt_phone' => BdPhone::normalize($this->input('alt_phone')),
            'activate' => $this->boolean('activate'),
        ];

        if (is_string($this->input('pppoe_username'))) {
            $data['pppoe_username'] = mb_strtolower(trim($this->input('pppoe_username')));
        }

        foreach (['nid', 'billing_day', 'monthly_discount', 'port'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = Format::toAsciiDigits(trim($this->input($field)));
            }
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $subscriber = $this->subscriber();
        $type = Package::query()->withTrashed()->find($this->input('package_id'))->connection_type ?? 'pppoe';
        $images = 'mimes:jpg,jpeg,png,webp';

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', new BdPhone],
            'alt_phone' => ['nullable', new BdPhone],
            'email' => ['nullable', 'email', 'max:120'],
            'nid' => ['nullable', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],
            'dob' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(array_keys(Subscriber::GENDERS))],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'zone_id' => ['required', 'exists:zones,id'],
            'network_node_id' => ['nullable', 'exists:network_nodes,id'],
            'port' => ['nullable', 'string', 'max:20'],
            'onu_mac' => ['nullable', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'onu_serial' => ['nullable', 'string', 'max:40'],
            'router_id' => [Rule::requiredIf($this->boolean('activate')), 'nullable', 'exists:routers,id'],
            'package_id' => ['required', Rule::exists('packages', 'id')->whereNull('deleted_at')],
            'pppoe_username' => [
                Rule::requiredIf($type !== 'static'), 'nullable', 'string', 'min:3', 'max:64', 'regex:/^[A-Za-z0-9._@-]+$/',
                Rule::unique('subscribers')->where('router_id', $this->input('router_id'))->whereNull('deleted_at')->ignore($subscriber?->id),
            ],
            'pppoe_password' => ['nullable', 'string', 'min:4', 'max:64', 'regex:/^\S+$/'],
            'static_ip' => [
                Rule::requiredIf($type === 'static'), 'nullable', 'ipv4',
                Rule::unique('subscribers')->whereNull('deleted_at')->ignore($subscriber?->id),
            ],
            'connection_date' => ['nullable', 'date'],
            'billing_day' => ['nullable', 'integer', 'between:1,28'],
            'monthly_discount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reseller_id' => ['nullable', Rule::exists('resellers', 'id')->whereNull('deleted_at')],
            'activate' => ['boolean'],
            'photo' => ['nullable', 'file', $images, 'max:2048'],
            'nid_files' => ['nullable', 'array', 'max:2'],
            'nid_files.*' => ['file', $images.',pdf', 'max:4096'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', $images.',pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name_bn' => __('Name (Bangla)'),
            'alt_phone' => __('Alternative mobile'),
            'nid' => __('NID number'),
            'guardian_name' => __('Father / husband name'),
            'zone_id' => __('Zone'),
            'network_node_id' => __('Box / ODB'),
            'onu_mac' => __('ONU MAC'),
            'router_id' => __('Router'),
            'package_id' => __('Package'),
            'pppoe_username' => __('PPPoE username'),
            'pppoe_password' => __('PPPoE password'),
            'static_ip' => __('Static IP'),
            'billing_day' => __('Billing day'),
            'reseller_id' => __('Reseller'),
            'nid_files.*' => __('NID copy'),
            'documents.*' => __('Document'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['nid.regex' => __('NID number must have 10, 13 or 17 digits.')];
    }

    /**
     * Subscriber fields, without uploads.
     *
     * @return array<string, mixed>
     */
    public function subscriberData(): array
    {
        return collect($this->validated())->except(['photo', 'nid_files', 'documents'])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function uploads(): array
    {
        return [
            'photo' => $this->file('photo'),
            'nid' => $this->file('nid_files', []),
            'documents' => $this->file('documents', []),
        ];
    }

    private function subscriber(): ?Subscriber
    {
        $subscriber = $this->route('subscriber');

        return $subscriber instanceof Subscriber ? $subscriber : null;
    }
}
