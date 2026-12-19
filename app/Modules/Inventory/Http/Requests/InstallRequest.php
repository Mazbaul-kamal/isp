<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Validation\Rule;

/**
 * Technician app: fit carried stock at a subscriber.
 */
class InstallRequest extends StockRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('inventory.use');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $base = [
            'item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'subscriber_id' => ['required', 'integer', Rule::exists('subscribers', 'id')->whereNull('deleted_at')],
            'note' => ['nullable', 'string', 'max:255'],
        ];

        if (! is_numeric($this->input('item_id')) || InventoryItem::query()->whereKey((int) $this->input('item_id'))->doesntExist()) {
            return $base;
        }

        return [...$base, ...$this->quantityRules()];
    }

    public function subscriber(): Subscriber
    {
        return Subscriber::query()->findOrFail($this->integer('subscriber_id'));
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'item_id' => __('Item')];
    }
}
