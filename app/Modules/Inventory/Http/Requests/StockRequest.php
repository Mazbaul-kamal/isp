<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\InventoryItem;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared parts of the stock forms: the item comes from the route, quantities may be typed in Bangla digits,
 * and serial-tracked items send serials[] instead of a quantity.
 */
abstract class StockRequest extends FormRequest
{
    public function item(): InventoryItem
    {
        $item = $this->route('item');

        return $item instanceof InventoryItem ? $item : InventoryItem::query()->findOrFail((int) $this->input('item_id'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['qty', 'unit_cost'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => Format::toAsciiDigits(trim($this->input($field)))]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function quantityRules(): array
    {
        return $this->item()->track_serial
            ? ['serials' => ['required', 'array', 'min:1', 'max:500'], 'serials.*' => ['integer']]
            : ['qty' => ['required', 'integer', 'between:1,1000000']];
    }

    public function qty(): int
    {
        return $this->integer('qty');
    }

    /**
     * @return list<int>
     */
    public function serialIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('serials', [])));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['qty' => __('Quantity'), 'serials' => __('Serials'), 'user_id' => __('Technician'), 'subscriber_id' => __('Subscriber'), 'unit_cost' => __('Unit cost')];
    }
}
