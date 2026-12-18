<?php

namespace Database\Factories;

use App\Modules\Network\Models\Router;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Router>
 */
class RouterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->city().' POP',
            'driver' => 'mikrotik',
            'host' => fake()->unique()->ipv4(),
            'api_port' => 8728,
            'api_ssl' => false,
            'username' => 'mkodex',
            'password' => 'secret',
            'status' => 'unknown',
            'is_active' => true,
        ];
    }
}
