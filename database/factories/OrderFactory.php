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
            'alternate_phone' => $this->faker->boolean(40) ? $this->faker->numerify('97########') : null,
            'order_date' => $this->faker->dateTimeBetween('-2 months', 'now'),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'courier_name' => $this->faker->randomElement(['Shipmozo', /* 'Shree Maruti', */ 'Bluedart']),
            'shipping_address' => $address,
            'billing_address' => $address,
            'city' => $city,
            'pincode' => $pincode,
            'notes' => $this->faker->boolean(25) ? $this->faker->sentence(6) : null,
            'shipping_cost' => $this->faker->randomElement([0, 40, 60, 99]),
            'amount' => $this->faker->randomFloat(2, 100, 2000),
            'imported_from' => null,
        ];
    }
}
