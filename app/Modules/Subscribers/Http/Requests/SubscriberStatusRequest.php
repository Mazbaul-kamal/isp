<?php

namespace App\Modules\Subscribers\Http\Requests;

use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriberStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('subscribers.status');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $needsReason = in_array($this->input('status'), [Subscriber::STATUS_SUSPENDED, Subscriber::STATUS_TERMINATED], true);

        return [
            'status' => ['required', Rule::in([Subscriber::STATUS_ACTIVE, Subscriber::STATUS_SUSPENDED, Subscriber::STATUS_TERMINATED])],
            'reason' => [Rule::requiredIf($needsReason), 'nullable', 'string', 'max:255'],
            'suspended_until' => ['nullable', 'date', 'after:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('Reason'), 'suspended_until' => __('Resume on')];
    }
}
