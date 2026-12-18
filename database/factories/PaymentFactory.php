<?php

namespace Database\Factories;

use App\Modules\Billing\Models\Payment;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'subscriber_id' => Subscriber::factory(),
            'amount' => fake()->randomElement([500, 800, 1000]),
            'method' => 'cash',
            'status' => Payment::STATUS_VERIFIED,
            'collected_at' => now(),
            'verified_at' => now(),
        ];
    }
}
