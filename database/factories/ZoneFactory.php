<?php

namespace Database\Factories;

use App\Modules\Network\Models\Zone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Zone>
 */
class ZoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Sherpur', 'Shibganj', 'Sonatola', 'Kahaloo', 'Dhunat', 'Gabtali', 'Adamdighi', 'Nandigram', 'Sariakandi', 'Dupchanchia']).' '.fake()->unique()->numberBetween(1, 9999),
            'code' => strtoupper(fake()->unique()->bothify('Z??#')),
            'is_active' => true,
        ];
    }
}
