<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Network\Models\Router;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RouterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('routers.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'api_ssl' => $this->boolean('api_ssl'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $editing = $this->route('router') instanceof Router;
        $mikrotik = $this->input('driver') === 'mikrotik';

        return [
            'name' => ['required', 'string', 'max:100'],
            'driver' => ['required', Rule::in(array_keys(Router::DRIVERS))],
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-:]+$/'],
            'api_port' => ['required', 'integer', 'between:1,65535'],
            'api_ssl' => ['boolean'],
            'username' => [Rule::requiredIf($mikrotik), 'nullable', 'string', 'max:100'],
            'password' => [Rule::requiredIf($mikrotik && ! $editing), 'nullable', 'string', 'max:255'],
            'radius_secret' => ['nullable', 'string', 'max:255'],
            'expired_profile' => ['nullable', 'string', 'max:100'],
            'zone_id' => ['nullable', 'exists:zones,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'host' => __('IP address / host'),
            'api_port' => __('API port'),
            'username' => __('API username'),
            'password' => __('API password'),
            'expired_profile' => __('Expired profile'),
        ];
    }
}
