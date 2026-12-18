<?php

namespace App\Modules\Network\Http\Requests;

use App\Modules\Network\Models\Zone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('zones.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active', true)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $zone = $this->route('zone');
        $exclude = $zone instanceof Zone ? $zone->descendantIds() : [];

        return [
            'name' => ['required', 'string', 'max:100'],
            'name_bn' => ['nullable', 'string', 'max:100'],
            'code' => ['nullable', 'alpha_dash', 'max:20', Rule::unique('zones')->ignore($zone instanceof Zone ? $zone->id : null)],
            'parent_id' => ['nullable', 'exists:zones,id', Rule::notIn($exclude)],
            'upazila_id' => ['nullable', 'exists:upazilas,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['parent_id' => __('Parent zone'), 'name_bn' => __('Name (Bangla)'), 'upazila_id' => __('Upazila')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['parent_id.not_in' => __('A zone cannot be inside itself or its own sub-zone.')];
    }
}
