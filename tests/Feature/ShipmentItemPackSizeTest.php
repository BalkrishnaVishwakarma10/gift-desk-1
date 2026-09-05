<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ShipmentItemPackSizeTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_plant_items_calculates_quantities_matching_box_pack_size(): void
    {
        // 1. Single plant with box_pack_size = 10 -> quantity = 10
        $project1 = Project::query()->create([
            'name'          => 'Green Corporate Pack',
            'code'          => 'GCP-01',
            'client_name'   => 'Tech Corp',
            'status'        => 'active',
            'product_name'  => 'Jade Plant',
            'box_pack_size' => 10,
            'amount'        => 1500.00,
        ]);

        $order1 = Order::query()->create([
            'project_id'       => $project1->id,
            'order_number'     => 'ORD-PACK-01',
            'order_date'       => now()->toDateString(),
            'customer_name'    => 'Alice Johnson',
            'customer_phone'   => '9876543210',
            'shipping_address' => 'Plot 45, Hadapsar, Pune',
            'pincode'          => '411028',
            'amount'           => 1500.00,
            'length'           => 20,
            'width'            => 20,
            'height'           => 20,
            'weight'           => 1000,
        ]);

        $items1 = $order1->resolvePlantItems();
        $this->assertCount(1, $items1);
        $this->assertEquals('Jade Plant', $items1[0]['product_name']);
        $this->assertEquals(10, $items1[0]['quantity']);
        $this->assertEquals(150.00, $items1[0]['unit_price']);
        $this->assertEquals(1500.00, $items1[0]['line_total']);

        // 2. Multiple plants (2 plants) with box_pack_size = 10 -> 10 units each
        $project2 = Project::query()->create([
            'name'          => 'Twin Plant Box',
            'code'          => 'TPB-02',
            'client_name'   => 'Design Studio',
            'status'        => 'active',
            'plant_items'   => [
                ['name' => 'Snake Plant', 'quantity' => 100],
                ['name' => 'Money Plant', 'quantity' => 100],
            ],
            'box_pack_size' => 10,
            'amount'        => 2000.00,
        ]);

        $order2 = Order::query()->create([
            'project_id'       => $project2->id,
            'order_number'     => 'ORD-PACK-02',
            'order_date'       => now()->toDateString(),
            'customer_name'    => 'Bob Smith',
            'customer_phone'   => '9876543211',
            'shipping_address' => 'Andheri West, Mumbai',
            'pincode'          => '400053',
            'amount'           => 2000.00,
            'length'           => 25,
            'width'            => 25,
            'height'           => 25,
            'weight'           => 1500,
        ]);

        $items2 = $order2->resolvePlantItems();
        $this->assertCount(2, $items2);
        $this->assertEquals('Snake Plant', $items2[0]['product_name']);
        $this->assertEquals(10, $items2[0]['quantity']);
        $this->assertEquals('Money Plant', $items2[1]['product_name']);
        $this->assertEquals(10, $items2[1]['quantity']);
        $totalVal = $items2[0]['line_total'] + $items2[1]['line_total'];
        $this->assertEquals(2000.00, $totalVal);
    }

    public function test_get_shipment_form_data_returns_all_plants_and_pack_size(): void
    {
        $user = User::query()->create([
            'name'     => 'Admin User',
            'email'    => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name'          => 'Corporate Mega Box',
            'code'          => 'CMB-01',
            'client_name'   => 'Infosys',
            'status'        => 'active',
            'plant_items'   => [
                ['name' => 'Bonsai Ficus'],
                ['name' => 'Peace Lily'],
                ['name' => 'Haworthia'],
            ],
            'box_pack_size' => 6,
            'amount'        => 1800.00,
        ]);

        $order = Order::query()->create([
            'project_id'       => $project->id,
            'order_number'     => 'ORD-MEGA-01',
            'order_date'       => now()->toDateString(),
            'customer_name'    => 'Rahul Verma',
            'customer_phone'   => '9876543212',
            'shipping_address' => 'Electronic City, Bengaluru',
            'pincode'          => '560100',
            'amount'           => 1800.00,
            'length'           => 30,
            'width'            => 30,
            'height'           => 30,
            'weight'           => 2000,
        ]);

        $response = $this->actingAs($user)->getJson("/api/orders/{$order->id}/shipment-form");

        $response->assertOk();
        $response->assertJson([
            'order_number'  => 'ORD-MEGA-01',
            'box_pack_size' => 6,
            'amount'        => 1800.00,
        ]);

        $data = $response->json();
        $this->assertCount(3, $data['items']);
        $this->assertEquals('Bonsai Ficus', $data['items'][0]['product_name']);
        $this->assertEquals(6, $data['items'][0]['quantity']);
        $this->assertEquals('Peace Lily', $data['items'][1]['product_name']);
        $this->assertEquals(6, $data['items'][1]['quantity']);
        $this->assertEquals('Haworthia', $data['items'][2]['product_name']);
        $this->assertEquals(6, $data['items'][2]['quantity']);
    }

    public function test_create_shipment_saves_custom_selected_items_and_quantities(): void
    {
        $user = User::query()->create([
            'name'     => 'Admin User',
            'email'    => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name'          => 'Diwali Gift Project',
            'code'          => 'DGP-01',
            'client_name'   => 'Reliance',
            'status'        => 'active',
            'plant_items'   => [
                ['name' => 'Aglaonema'],
                ['name' => 'Lucky Bamboo'],
            ],
            'box_pack_size' => 4,
            'amount'        => 1600.00,
        ]);

        $order = Order::query()->create([
            'project_id'       => $project->id,
            'order_number'     => 'ORD-DIWALI-01',
            'order_date'       => now()->toDateString(),
            'customer_name'    => 'Pooja Sharma',
            'customer_phone'   => '9876543213',
            'shipping_address' => '123 Marine Drive, Mumbai',
            'pincode'          => '400001',
            'amount'           => 1600.00,
            'length'           => 20,
            'width'            => 20,
            'height'           => 20,
            'weight'           => 1200,
        ]);

        // Partner config for testing
        Setting::setValue('courier_partners', json_encode([
            [
                'id'                 => 'bd-1',
                'name'               => 'Blue Dart',
                'api_base_url'       => 'https://apigateway-uat.bluedart.com',
                'public_key'         => 'test-id',
                'private_key'        => 'test-secret',
                'client_code'        => 'BOM00001',
                'password'           => 'test-jwt-token-123',
                'is_active'          => true,
                'active_environment' => 'test',
                'test'               => [
                    'public_key'  => 'test-id',
                    'private_key' => 'test-secret',
                    'client_code' => 'BOM00001',
                    'password'    => 'test-jwt-token-123',
                ],
            ]
        ]));

        $this->mock(\App\Services\BlueDartService::class, function (\Mockery\MockInterface $mock) {
            $mock->shouldReceive('checkServiceability')
                ->andReturn(true);
            $mock->shouldReceive('getTransitTime')
                ->andReturn(['expected_delivery' => '3 Days']);
            $mock->shouldReceive('calculateRate')
                ->andReturn(['rate' => 120.00]);
            $mock->shouldReceive('generateWaybill')
                ->andReturn([
                    'success'           => true,
                    'awb'               => '77700011122',
                    'label_pdf_content' => null,
                    'raw_response'      => ['AWBNo' => '77700011122'],
                ]);
        });

        $customSelectedItems = [
            [
                'product_name' => 'Aglaonema',
                'sku'          => 'DGP-01-PLT-01',
                'quantity'     => 3,
                'unit_price'   => 400.00,
                'line_total'   => 1200.00,
            ],
        ];

        $response = $this->actingAs($user)->postJson('/api/shipments/create', [
            'order_ids'         => [$order->id],
            'courier_selection' => 'Blue Dart',
            'items'             => $customSelectedItems,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertCount(1, $order->items);
        $this->assertEquals('Aglaonema', $order->items->first()->product_name);
        $this->assertEquals(3, $order->items->first()->quantity);

        $log = $order->latest_shipment_log;
        $this->assertNotNull($log);
        $this->assertArrayHasKey('items', $log->metadata);
        $this->assertEquals('Aglaonema', $log->metadata['items'][0]['product_name']);
        $this->assertEquals(3, $log->metadata['items'][0]['quantity']);
    }
}
