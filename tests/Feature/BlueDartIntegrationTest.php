<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BlueDartIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::setValue('courier_partners', json_encode([[
            'id'           => 'bd-uuid-1234',
            'name'         => 'Blue Dart',
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'public_key'   => 'test-client-id',
            'private_key'  => 'test-client-secret',
            'client_code'  => 'BOM00001',
            'username'     => 'test-login-id',
            'password'     => 'test-license-key',
            'warehouse_id' => 'WH-TEST',
            'is_active'    => true,
        ]]), 'courier');
    }

    public function test_it_verifies_bluedart_connection_testing(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
        ]);

        $response = $this->actingAs($user)->post(route('courier-settings.test'), [
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'public_key'   => 'test-client-id',
            'private_key'  => 'test-client-secret',
            'client_code'  => 'BOM00001',
            'username'     => 'test-login-id',
            'password'     => 'test-license-key',
        ]);

        $response->assertJson([
            'success' => true,
            'message' => 'Blue Dart JWT Token generated successfully! Token is valid for 24 hours.',
        ]);
    }

    public function test_it_queries_bluedart_api_for_serviceability(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BLUE-01',
            'customer_name' => 'John Client',
            'customer_phone' => '9999999999',
            'shipping_address' => '123 Test Street, Mumbai',
            'pincode' => '400057',
            'order_date' => now(),
            'subtotal' => 100,
            'shipping_cost' => 10,
            'tax_amount' => 5,
            'grand_total' => 115,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/check-rates', [
            'orders' => [
                [
                    'id' => $order->id,
                    'length' => 10,
                    'width' => 10,
                    'height' => 10,
                    'weight' => 500,
                    'pincode' => '400057'
                ]
            ],
            'courier'  => 'Blue Dart',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertTrue($data[$order->id]['serviceable']);
        $this->assertEquals('Blue Dart', $data[$order->id]['courier_name']);
    }

    public function test_it_books_shipment_via_bluedart_generate_waybill(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BLUE-02',
            'customer_name' => 'John Client',
            'customer_phone' => '9999999999',
            'shipping_address' => '123 Test Street, Mumbai',
            'pincode' => '400057',
            'order_date' => now(),
            'subtotal' => 100,
            'shipping_cost' => 10,
            'tax_amount' => 5,
            'grand_total' => 115,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'IsError' => false,
                'AWBNo' => '76662235090',
                'AWBPrintContent' => base64_encode('Fake PDF Label Content'),
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Blue Dart',
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertEquals('76662235090', $data['results'][0]['tracking_number']);
        $this->assertEquals('Blue Dart', $data['results'][0]['courier_name']);

        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('generated', $order->printing_status);
    }

    public function test_it_uses_custom_bluedart_config_fields(): void
    {
        $user = User::query()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'ORD-BLUE-03',
            'customer_name' => 'John Client',
            'customer_phone' => '9999999999',
            'shipping_address' => '123 Test Street, Mumbai',
            'pincode' => '400057',
            'order_date' => now(),
            'subtotal' => 100,
            'shipping_cost' => 10,
            'tax_amount' => 5,
            'grand_total' => 115,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Overwrite standard setting with custom bluedart configuration fields
        Setting::setValue('courier_partners', json_encode([[
            'id'           => 'bd-uuid-1234',
            'name' => 'Blue Dart',
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'public_key'   => 'test-client-id',
            'private_key'  => 'test-client-secret',
            'client_code'  => 'BOM00001',
            'username'     => 'test-login-id',
            'password'     => 'test-license-key',
            'warehouse_id' => 'WH-TEST',
            'is_active'    => true,
            'origin_area'  => 'PNQ',
            'product_code' => 'E',
            'sub_product_code' => 'DP',
            'pack_type'    => 'B',
        ]]), 'courier');

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'IsError' => false,
                'AWBNo' => '76662235091',
                'AWBPrintContent' => base64_encode('Fake PDF Label Content'),
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Blue Dart',
        ]);

        $response->assertStatus(200);

        // Check finder request body
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (str_contains($request->url(), 'GetServicesforPincodeAndProduct')) {
                $body = $request->data();
                return ($body['ProductCode'] ?? '') === 'E' &&
                       ($body['SubProductCode'] ?? '') === 'DP' &&
                       ($body['PackType'] ?? '') === 'B' &&
                       ($body['profile']['Area'] ?? '') === 'PNQ';
            }
            return true;
        });

        // Check waybill request body
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if (str_contains($request->url(), 'GenerateWayBill')) {
                $body = $request->data();
                return ($body['Request']['Services']['ProductCode'] ?? '') === 'E' &&
                       ($body['Request']['Services']['SubProductCode'] ?? '') === 'DP' &&
                       ($body['Profile']['Area'] ?? '') === 'PNQ';
            }
            return true;
        });
    }
}
