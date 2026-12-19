<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Services\InventoryService;
use Illuminate\Validation\Rule;

class StockInRequest extends StockRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('inventory.stock');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...($this->item()->track_serial
                ? ['serial_list' => ['required', 'string', 'max:30000']]
                : ['qty' => ['required', 'integer', 'between:1,1000000']]),
            'reason' => ['required', Rule::in(array_diff(array_keys(StockMovement::IN_REASONS), ['repaired']))],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'reference' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return list<array{serial: string, mac: string|null}>
     */
    public function serialRows(): array
    {
        return InventoryService::parseSerials((string) $this->input('serial_list', ''));
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'serial_list' => __('Serial numbers'), 'reference' => __('Reference')];
    }
}
