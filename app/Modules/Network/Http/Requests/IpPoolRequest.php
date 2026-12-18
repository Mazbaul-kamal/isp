<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Network\Models\IpPool;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IpPoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('routers.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['static_ip_charge' => $this->input('static_ip_charge') ?: 0]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $pool = $this->route('pool');

        return [
            'router_id' => ['required', 'exists:routers,id'],
            'name' => ['required', 'string', 'max:60', Rule::unique('ip_pools')->where('router_id', $this->input('router_id'))->whereNull('deleted_at')->ignore($pool instanceof IpPool ? $pool->id : null)],
            'type' => ['required', Rule::in(array_keys(IpPool::TYPES))],
            'range_start' => ['required', 'ipv4'],
            'range_end' => ['required', 'ipv4', function (string $attribute, mixed $value, Closure $fail): void {
                $start = ip2long((string) $this->input('range_start'));
                $end = ip2long((string) $value);

                if ($start !== false && $end !== false && $end < $start) {
                    $fail(__('The last IP must come after the first IP.'));
                }
            }],
            'gateway' => ['nullable', 'ipv4'],
            'static_ip_charge' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'range_start' => __('First IP'),
            'range_end' => __('Last IP'),
            'static_ip_charge' => __('Monthly charge per static IP'),
            'router_id' => __('Router'),
        ];
    }
}
