<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Network\Models\Package;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('packages.manage');
    }

    protected function prepareForValidation(): void
    {
        foreach (['price', 'download_mbps', 'upload_mbps', 'validity_days'] as $number) {
            if ($this->filled($number)) {
                $this->merge([$number => str_replace(',', '', Format::toAsciiDigits((string) $this->input($number)))]);
            }
        }

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'show_in_portal' => $this->boolean('show_in_portal'),
            'upload_mbps' => $this->input('upload_mbps') ?: $this->input('download_mbps'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $package = $this->route('package');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('packages')->whereNull('deleted_at')->ignore($package instanceof Package ? $package->id : null)],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'connection_type' => ['required', Rule::in(array_keys(Package::TYPES))],
            'download_mbps' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'upload_mbps' => ['required', 'numeric', 'min:0.1', 'max:100000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'validity_days' => ['required', 'integer', 'between:1,366'],
            'router_profile' => [Rule::requiredIf($this->input('connection_type') !== 'static'), 'nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
            'show_in_portal' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'between:0,9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'download_mbps' => __('Download speed'),
            'upload_mbps' => __('Upload speed'),
            'price' => __('Monthly price'),
            'validity_days' => __('Validity'),
            'router_profile' => __('Router profile'),
        ];
    }
}
