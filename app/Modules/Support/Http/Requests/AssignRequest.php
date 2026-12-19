<?php

namespace App\Modules\Support\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('tickets.assign');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)->whereNull('deleted_at')->whereNull('reseller_id')],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['assigned_to' => __('Assign to')];
    }
}
