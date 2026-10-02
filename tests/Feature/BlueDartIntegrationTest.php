<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use App\Services\BlueDartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
            'id' => 'bd-uuid-1234',
            'name' => 'Blue Dart',
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'public_key' => 'test-client-id',
            'private_key' => 'test-client-secret',
            'client_code' => 'BOM00001',
            'username' => 'test-login-id',
            'password' => 'test-license-key',
            'warehouse_id' => 'WH-TEST',
            'is_active' => true,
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
            'public_key' => 'test-client-id',
            'private_key' => 'test-client-secret',
            'client_code' => 'BOM00001',
            'username' => 'test-login-id',
            'password' => 'test-license-key',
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
            'shipping_cost' => 10,
            'amount' => 115,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-08-22',
                    'ExpectedDatePOD' => '2026-08-22',
                    'ServiceCenter' => 'MUM',
                    'IsError' => 'false',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/check-rates', [
            'orders' => [
                [
                    'id' => $order->id,
                    'length' => 10,
                    'width' => 10,
                    'height' => 10,
                    'weight' => 500,
                    'pincode' => '400057',
                ],
            ],
            'courier' => 'Blue Dart',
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
            'shipping_cost' => 10,
            'amount' => 115,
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
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-08-22',
                    'ExpectedDatePOD' => '2026-08-22',
                    'ServiceCenter' => 'MUM',
                    'IsError' => 'false',
                ],
            ], 200),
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
            'shipping_cost' => 10,
            'amount' => 115,
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
        ]);

        // Overwrite standard setting with custom bluedart configuration fields
        Setting::setValue('courier_partners', json_encode([[
            'id' => 'bd-uuid-1234',
            'name' => 'Blue Dart',
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'public_key' => 'test-client-id',
            'private_key' => 'test-client-secret',
            'client_code' => 'BOM00001',
            'username' => 'test-login-id',
            'password' => 'test-license-key',
            'warehouse_id' => 'WH-TEST',
            'is_active' => true,
            'origin_area' => 'PNQ',
            'product_code' => 'E',
            'sub_product_code' => 'DP',
            'pack_type' => 'B',
        ]]), 'courier');

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/finder/v1/GetServicesforPincodeAndProduct*' => Http::response(['IsError' => false], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/GenerateWayBill*' => Http::response([
                'IsError' => false,
                'AWBNo' => '76662235091',
                'AWBPrintContent' => base64_encode('Fake PDF Label Content'),
            ], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/transit/v1/GetDomesticTransitTimeForPinCodeandProduct*' => Http::response([
                'GetDomesticTransitTimeForPinCodeandProductResult' => [
                    'ErrorMessage' => 'Valid',
                    'ExpectedDateDelivery' => '2026-08-22',
                    'ExpectedDatePOD' => '2026-08-22',
                    'ServiceCenter' => 'MUM',
                    'IsError' => 'false',
                ],
            ], 200),
        ]);

        $response = $this->actingAs($user)->post('/api/shipments/create', [
            'order_ids' => [$order->id],
            'courier_selection' => 'Blue Dart',
        ]);

        $response->assertStatus(200);

        // Check finder request body
        Http::assertSent(function (Request $request) {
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
        Http::assertSent(function (Request $request) {
            if (str_contains($request->url(), 'GenerateWayBill')) {
                $body = $request->data();

                return ($body['Request']['Services']['ProductCode'] ?? '') === 'E' &&
                       ($body['Request']['Services']['SubProductCode'] ?? '') === 'DP' &&
                       ($body['Profile']['Area'] ?? '') === 'PNQ';
            }

            return true;
        });
    }

    public function test_it_prepares_waybill_data_object_properly(): void
    {
        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'BD-ORD-101',
            'customer_name' => 'John Customer',
            'order_date' => now(),
            'shipping_address' => 'Test Address Street 1',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 1500,
        ]);

        $order->items()->create([
            'product_name' => 'Money Plant Marble Queen',
            'sku' => 'pg-money-plant-marble-queen',
            'quantity' => 1,
            'unit_price' => 1500,
            'line_total' => 1500,
        ]);

        $partner = [
            'client_code' => 'TEST_CLIENT_CODE',
            'origin_area' => 'PNQ',
            'gstin' => '27AAAAA0000A1Z5',
        ];

        $blueDartService = app(BlueDartService::class);
        $data = $blueDartService->prepareWaybillData($partner, ['length' => 12, 'width' => 12, 'height' => 12, 'weight' => 1000], $order);

        $this->assertArrayHasKey('Shipper', $data);
        $this->assertArrayHasKey('Consignee', $data);
        $this->assertArrayHasKey('Services', $data);
        $this->assertArrayHasKey('Returnadds', $data);

        $this->assertEquals('PNQ', $data['Shipper']['OriginArea']);
        $this->assertEquals('TEST_CLIENT_CODE', $data['Shipper']['CustomerCode']);
        $this->assertEquals('John Customer', $data['Consignee']['ConsigneeName']);
        $this->assertEquals('411001', $data['Consignee']['ConsigneePincode']);
        $this->assertEquals('BD-ORD-101', $data['Services']['CreditReferenceNo']);
        $this->assertEquals('BD-ORD-101', $data['Services']['InvoiceNo']);
        $this->assertArrayHasKey('Commodity', $data['Services']);
        $this->assertArrayHasKey('itemdtl', $data['Services']);
        $this->assertNotEmpty($data['Services']['itemdtl']);
        $this->assertEquals('412201', $data['Returnadds']['ReturnPincode']);
    }

    public function test_it_throws_exception_if_order_items_are_empty(): void
    {
        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'BD-ORD-EMPTY',
            'customer_name' => 'Empty Items Customer',
            'order_date' => now(),
            'shipping_address' => 'Test Address Street 1',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 1000,
        ]);

        $partner = [
            'client_code' => 'TEST_CLIENT_CODE',
            'origin_area' => 'PNQ',
        ];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Item cannot be empty for Order #BD-ORD-EMPTY.');

        $blueDartService = app(BlueDartService::class);
        $blueDartService->prepareWaybillData($partner, ['length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500], $order);
    }

    public function test_it_generates_bulk_waybills_using_import_data_api(): void
    {
        $project = Project::query()->create([
            'name' => 'Plantsguru project',
            'code' => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id' => $project->id,
            'order_number' => 'BD-BULK-1',
            'customer_name' => 'Bulk Customer 1',
            'order_date' => now(),
            'shipping_address' => 'Test Address Street 1',
            'pincode' => '411001',
            'city' => 'Pune',
            'amount' => 1200,
        ]);

        $order->items()->create([
            'product_name' => 'Bonsai Plant',
            'sku' => 'pg-bonsai-plant',
            'quantity' => 1,
            'unit_price' => 1200,
            'line_total' => 1200,
        ]);

        $partner = [
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'client_code' => 'BOM00001',
            'public_key' => 'test-client-id',
            'private_key' => 'test-client-secret',
            'password' => 'test-jwt-token-123',
            'active_environment' => 'test',
        ];

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/ImportData*' => Http::response([
                'ImportDataResult' => [
                    ['AWBNo' => '76662235091', 'Status' => 'SUCCESS'],
                ],
            ], 200),
        ]);

        $blueDartService = app(BlueDartService::class);
        $res = $blueDartService->generateBulkWaybills($partner, [
            ['order' => $order, 'booking' => ['length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500]],
        ]);

        $this->assertTrue($res['success']);
        $this->assertNotEmpty($res['results']);
    }

    public function test_it_updates_bluedart_ewaybill(): void
    {
        $partner = [
            'api_base_url' => 'https://apigateway-uat.bluedart.com',
            'client_code' => 'BOM00001',
            'public_key' => 'test-client-id',
            'private_key' => 'test-client-secret',
            'password' => 'test-jwt-token-123',
            'active_environment' => 'test',
        ];

        Http::fake([
            'https://apigateway-uat.bluedart.com/in/transportation/token/v1/login*' => Http::response(['JWTToken' => 'fake-jwt-token-123'], 200),
            'https://apigateway-uat.bluedart.com/in/transportation/waybill/v1/UpdateEWayBill*' => Http::response([
                'UpdateEWayBillResult' => [
                    'IsError' => false,
                    'Status' => ['SUCCESS'],
                ],
            ], 200),
        ]);

        $blueDartService = app(BlueDartService::class);
        $res = $blueDartService->updateWaybill($partner, [
            'waybill_number' => '76662235091',
            'seller_gst_no' => '27AAAAA0000A1Z5',
            'ewaybill_number' => '121212121212',
            'ewaybill_date' => '2026-08-06',
            'invoice_number' => 'INV-10001',
            'invoice_date' => '2026-08-06',
        ]);

        $this->assertTrue($res['success']);
        $this->assertStringContainsString('E-Waybill updated successfully', $res['message']);
    }
}
