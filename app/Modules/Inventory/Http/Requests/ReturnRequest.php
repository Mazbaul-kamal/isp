<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Models\User;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Validation\Rule;

class ReturnRequest extends StockRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('inventory.issue');
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['faulty' => $this->boolean('faulty')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $serial = $this->item()->track_serial;

        return [
            ...$this->quantityRules(),
            'source' => [Rule::requiredIf(! $serial), 'nullable', Rule::in(['technician', 'subscriber'])],
            'user_id' => [Rule::requiredIf(! $serial && $this->input('source') === 'technician'), 'nullable', 'integer', 'exists:users,id'],
            'subscriber_id' => [Rule::requiredIf(! $serial && $this->input('source') === 'subscriber'), 'nullable', 'integer', 'exists:subscribers,id'],
            'faulty' => ['boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function technician(): ?User
    {
        return $this->input('source') === 'technician' ? User::query()->find($this->integer('user_id')) : null;
    }

    public function subscriber(): ?Subscriber
    {
        return $this->input('source') === 'subscriber' ? Subscriber::query()->find($this->integer('subscriber_id')) : null;
    }
}
