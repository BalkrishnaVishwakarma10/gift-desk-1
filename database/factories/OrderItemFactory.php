<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
final class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    private const array PRODUCTS = [
        ['name' => 'Money Plant (Golden Pothos)', 'price' => 199.00],
        ['name' => 'Snake Plant (Sansevieria)', 'price' => 249.00],
        ['name' => 'Areca Palm', 'price' => 399.00],
        ['name' => 'Peace Lily', 'price' => 299.00],
        ['name' => 'Ceramic Planter - Medium', 'price' => 149.00],
        ['name' => 'Ceramic Planter - Large', 'price' => 249.00],
        ['name' => 'Organic Potting Mix (5kg)', 'price' => 179.00],
        ['name' => 'Jade Plant', 'price' => 179.00],
        ['name' => 'Aloe Vera Plant', 'price' => 129.00],
        ['name' => 'Bamboo Plant Set', 'price' => 349.00],
    ];

    public function definition(): array
    {
        $product = $this->faker->randomElement(self::PRODUCTS);
        $quantity = $this->faker->numberBetween(1, 5);
        $lineTotal = round($product['price'] * $quantity, 2);

        return [
            'order_id' => Order::factory(),
            'product_name' => $product['name'],
            'sku' => 'SKU-' . strtoupper($this->faker->bothify('??###')),
            'quantity' => $quantity,
            'unit_price' => $product['price'],
            'line_total' => $lineTotal,
            'notes' => null,
        ];
    }
}
