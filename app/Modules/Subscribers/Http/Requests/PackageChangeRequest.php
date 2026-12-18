<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('subscribers.package');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $subscriber = $this->route('subscriber');

        return [
            'package_id' => [
                'required',
                Rule::exists('packages', 'id')->where('is_active', true)->whereNull('deleted_at'),
                Rule::notIn([$subscriber instanceof Subscriber ? $subscriber->package_id : null]),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['package_id.not_in' => __('The subscriber is already on this package.')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['package_id' => __('New package')];
    }
}
