<?php

namespace Database\Factories;

use App\Modules\Subscribers\Models\ConnectionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConnectionRequest>
 */
class ConnectionRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '018'.fake()->unique()->numerify('########'),
            'address' => fake()->streetAddress(),
            'source' => 'office',
            'connection_charge' => 1000,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (ConnectionRequest $r) => $r->forceFill(['number' => 'NC'.str_pad((string) $r->id, 5, '0', STR_PAD_LEFT)])->saveQuietly());
    }

    public function atStage(string $stage): static
    {
        return $this->afterMaking(fn (ConnectionRequest $r) => $r->forceFill(['stage' => $stage]));
    }
}
