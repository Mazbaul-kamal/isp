<?php

namespace Database\Factories;

use App\Modules\Network\Models\IpPool;
use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IpPool>
 */
class IpPoolFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $octet = fake()->unique()->numberBetween(1, 250);

        return [
            'router_id' => Router::factory(),
            'name' => 'pool-'.$octet,
            'type' => 'dynamic',
            'range_start' => "10.{$octet}.0.2",
            'range_end' => "10.{$octet}.3.254",
        ];
    }
}
