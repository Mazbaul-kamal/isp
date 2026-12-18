<?php

namespace Database\Factories;

use App\Modules\Network\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $speed = fake()->randomElement([5, 10, 15, 20, 30, 50, 100]);

        return [
            'name' => 'Home '.$speed.' Mbps '.fake()->unique()->numberBetween(1, 9999),
            'connection_type' => 'pppoe',
            'download_mbps' => $speed,
            'upload_mbps' => $speed,
            'price' => 300 + $speed * 20,
            'validity_days' => 30,
            'router_profile' => $speed.'Mbps',
            'is_active' => true,
            'show_in_portal' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
