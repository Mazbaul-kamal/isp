<?php

namespace Database\Factories;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $from = Carbon::today()->startOfMonth();
        $total = fake()->randomElement([500, 800, 1000, 1500]);

        return [
            'subscriber_id' => Subscriber::factory(),
            'billing_month' => $from,
            'period_from' => $from,
            'period_to' => $from->copy()->endOfMonth(),
            'subtotal' => $total,
            'discount' => 0,
            'total' => $total,
            'paid' => 0,
            'due' => $total,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => $from->copy()->addDays(3),
        ];
    }
}
