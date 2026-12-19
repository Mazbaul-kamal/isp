<?php

namespace Database\Factories;

use App\Modules\Resellers\Models\Reseller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reseller>
 */
class ResellerFactory extends Factory
{
    protected $model = Reseller::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'company' => fake()->company().' Net',
            'phone' => '017'.fake()->unique()->numerify('########'),
            'credit_limit' => 0,
            'commission_rate' => 20,
            'status' => Reseller::STATUS_ACTIVE,
        ];
    }

    public function withBalance(float $amount): static
    {
        return $this->afterCreating(fn (Reseller $reseller) => $reseller->forceFill(['balance' => $amount])->saveQuietly());
    }
}
