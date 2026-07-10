<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $city = $this->faker->city();
        $pincode = $this->faker->numerify('######');
        $address = $this->faker->streetAddress() . ", " . $city . " - " . $pincode;

        return [
            'project_id' => Project::factory(),
            'order_number' => 'ORD-' . strtoupper($this->faker->unique()->bothify('######??')),
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->safeEmail(),
            'customer_phone' => $this->faker->numerify('98########'),
            'order_date' => $this->faker->dateTimeBetween('-2 months', 'now'),
            'status' => 'pending',
            'packaging_status' => 'not_booked',
            'courier_name' => $this->faker->randomElement(['Delhivery', 'BlueDart', 'Ekart', 'DTDC', 'Shadowfax']),
            'shipping_address' => $address,
            'billing_address' => $address,
            'city' => $city,
            'pincode' => $pincode,
            'notes' => $this->faker->boolean(25) ? $this->faker->sentence(6) : null,
            'subtotal' => 0,
            'shipping_cost' => $this->faker->randomElement([0, 40, 60, 99]),
            'tax_amount' => 0,
            'grand_total' => 0,
            'imported_from' => null,
        ];
    }
}
