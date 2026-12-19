<?php

namespace Database\Factories;

use App\Modules\Inventory\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    protected $model = InventoryItem::class;

    public function definition(): array
    {
        return [
            'name' => 'Connector '.fake()->unique()->bothify('??-###'),
            'category' => 'connector',
            'unit' => 'pcs',
            'track_serial' => false,
            'unit_cost' => 25,
            'low_stock_level' => 0,
            'is_active' => true,
        ];
    }

    public function onu(): static
    {
        return $this->state(fn (): array => ['name' => 'ONU '.fake()->unique()->bothify('EG####'), 'category' => 'onu', 'track_serial' => true, 'unit_cost' => 1450]);
    }

    public function cable(): static
    {
        return $this->state(fn (): array => ['name' => 'Drop cable '.fake()->unique()->numerify('#F-###'), 'category' => 'cable', 'unit' => 'meter', 'unit_cost' => 6]);
    }
}
