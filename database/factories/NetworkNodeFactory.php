<?php

namespace Database\Factories;

use App\Modules\Network\Models\NetworkNode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NetworkNode>
 */
class NetworkNodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'box',
            'name' => 'Box '.fake()->unique()->numberBetween(1, 9999),
            'total_ports' => 8,
        ];
    }
}
