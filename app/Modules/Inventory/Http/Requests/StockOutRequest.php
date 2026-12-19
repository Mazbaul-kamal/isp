<?php

namespace App\Modules\Inventory\Http\Requests;

use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Validation\Rule;

class StockOutRequest extends StockRequest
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
            ...$this->quantityRules(),
            'reason' => ['required', Rule::in(array_keys(StockMovement::OUT_REASONS))],
            'note' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'note' => __('Note')];
    }
}
