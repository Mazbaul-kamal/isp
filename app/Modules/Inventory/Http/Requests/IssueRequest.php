<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Validation\Rule;

class IssueRequest extends StockRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('inventory.issue');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->quantityRules(),
            'target' => ['required', Rule::in(['technician', 'subscriber'])],
            'user_id' => ['required_if:target,technician', 'nullable', 'integer', Rule::exists('users', 'id')->where('status', User::STATUS_ACTIVE)],
            'subscriber_id' => ['required_if:target,subscriber', 'nullable', 'integer', Rule::exists('subscribers', 'id')->whereNull('deleted_at')],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function technician(): ?User
    {
        return $this->input('target') === 'technician' ? User::query()->find($this->integer('user_id')) : null;
    }

    public function subscriber(): ?Subscriber
    {
        return $this->input('target') === 'subscriber' ? Subscriber::query()->find($this->integer('subscriber_id')) : null;
    }
}
