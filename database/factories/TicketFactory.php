<?php

namespace Database\Factories;

use App\Modules\Support\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'contact_name' => fake()->name(),
            'contact_phone' => '017'.fake()->numerify('########'),
            'subject' => fake()->randomElement(['No internet', 'Slow speed', 'Fiber cut', 'ONU red light']),
            'channel' => 'phone',
            'priority' => 'normal',
            'status' => Ticket::STATUS_OPEN,
            'sla_due_at' => now()->addDay(),
        ];
    }
}
