<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\InventoryItem;
use App\Support\Format;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('inventory.manage');
    }

    protected function prepareForValidation(): void
    {
        $data = ['is_active' => $this->boolean('is_active'), 'track_serial' => $this->boolean('track_serial')];

        foreach (['unit_cost', 'low_stock_level'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = Format::toAsciiDigits(trim($this->input($field)));
            }
        }

        if ($this->filled('sku')) {
            $data['sku'] = strtoupper(trim((string) $this->input('sku')));
        }

        $this->merge($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $itemId = $item instanceof InventoryItem ? $item->id : null;
        $hasStock = $item instanceof InventoryItem && ($item->stock_qty > 0 || $item->movements()->exists());

        return [
            'name' => ['required', 'string', 'max:120'],
            'name_bn' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('inventory_items', 'sku')->ignore($itemId)],
            'category' => ['required', Rule::in(array_keys(InventoryItem::CATEGORIES))],
            'unit' => ['required', Rule::in(array_keys(InventoryItem::UNITS)), ...($hasStock ? [Rule::in([$item->unit])] : [])],
            'track_serial' => ['boolean', ...($hasStock ? [Rule::in([$item->track_serial])] : [])],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'low_stock_level' => ['nullable', 'integer', 'between:0,1000000'],
            'is_active' => ['boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit.in' => __('The unit cannot change once the item has stock history.'),
            'track_serial.in' => __('Serial tracking cannot change once the item has stock history.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sku' => __('SKU'), 'unit_cost' => __('Unit cost'), 'low_stock_level' => __('Low stock alert at')];
    }
}
