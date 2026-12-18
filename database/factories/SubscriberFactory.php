<?php

namespace Database\Factories;

use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscriber>
 */
class SubscriberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '017'.fake()->unique()->numerify('########'),
            'address' => fake()->streetAddress(),
            'zone_id' => Zone::factory(),
            'package_id' => Package::factory(),
            'router_id' => Router::factory(),
            'connection_type' => 'pppoe',
            'pppoe_username' => fake()->unique()->userName(),
            'pppoe_password' => (string) fake()->numberBetween(100000, 999999),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Subscriber $subscriber): void {
            if (! $subscriber->code) {
                $subscriber->forceFill(['code' => 'C'.str_pad((string) $subscriber->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'connection_date' => now()->subMonths(2)->toDateString(),
            'billing_day' => now()->day > 28 ? 28 : now()->day,
            'expires_at' => now()->addDays(15)->toDateString(),
        ])->afterMaking(fn (Subscriber $s) => $s->forceFill(['status' => Subscriber::STATUS_ACTIVE]));
    }
}
