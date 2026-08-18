<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\Warehouse;
use App\Services\ShipmozoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipmozoDraftShipmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_saves_draft_shipment_and_avoids_duplicate_push_order_on_retry(): void
    {
        $user = \App\Models\User::query()->create([
            'name'     => 'John Doe',
            'email'    => 'john@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name'        => 'Plantsguru project',
            'code'        => 'PG',
            'client_name' => 'Self',
        ]);

        $order = Order::query()->create([
            'project_id'      => $project->id,
            'order_number'    => 'ORD-DRAFT-999',
            'customer_name'   => 'John Doe',
            'customer_email'  => 'john@example.com',
            'customer_phone'  => '9876543210',
            'order_date'      => now(),
            'shipping_address'=> '123 Test St, Pune, MH, 411001',
            'pincode'         => '411001',
            'weight'          => 500,
            'length'          => 10,
            'width'           => 10,
            'height'          => 10,
            'amount'          => 1500,
            'shipment_status' => 'not_booked',
        ]);

        $partner = [
            'name'                => 'Shipmozo',
            'active_environment'  => 'test',
            'api_base_url'        => 'https://api.shipmozo.com/v1',
            'public_key'          => 'mock_pub_key',
            'private_key'         => 'mock_priv_key',
            'warehouse_id'        => '1',
        ];

        $bookingParams = [
            'courier_name' => 'Xpressbees',
            'pincode'      => '411001',
            'weight'       => 500,
            'length'       => 10,
            'width'        => 10,
            'height'       => 10,
        ];

        // Mock Shipmozo API responses using Http::sequence() for assign-courier
        Http::fake([
            'https://api.shipmozo.com/v1/push-order' => Http::response([
                'result'  => '1',
                'message' => 'Success',
                'data'    => [
                    'Info'         => 'Order Pushed Successfully',
                    'order_id'     => 'SHIP-SM-888',
                    'reference_id' => 'REF-SM-12345',
                ],
            ], 200),
            'https://api.shipmozo.com/v1/rate-calculator' => Http::response([
                'result' => '1',
                'data'   => [
                    ['id' => 42, 'name' => 'Xpressbees', 'total_charges' => 120]
                ],
            ], 200),
            'https://api.shipmozo.com/v1/assign-courier' => Http::sequence()
                ->push(['result' => '0', 'message' => 'Courier Service Unavailable'], 400)
                ->push(['result' => '1', 'message' => 'Courier Assigned Successfully'], 200),
            'https://api.shipmozo.com/v1/schedule-pickup' => Http::response([
                'result' => '1',
                'data'   => [
                    'awb_number' => 'AWB-SM-998877',
                ],
            ], 200),
        ]);

        $service = new ShipmozoService();
        $result = $service->generateWaybill($partner, $bookingParams, $order);

        // Verify attempt 1 failed with assign-courier error
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('assign-courier error', $result['message']);

        // Verify order is saved in draft status with both ship_id and reference_id
        $order->refresh();
        $this->assertEquals('draft', $order->shipment_status);
        $this->assertEquals('SHIP-SM-888', $order->ship_id);
        $this->assertEquals('REF-SM-12345', $order->reference_id);

        // Verify draft ShipmentLog exists with reference_id and ship_id
        $draftLog = ShipmentLog::where('order_id', $order->id)
            ->where('shipment_status', 'draft')
            ->first();
        $this->assertNotNull($draftLog);
        $this->assertEquals('REF-SM-12345', $draftLog->tracking_number);
        $this->assertEquals('SHIP-SM-888', $draftLog->metadata['ship_id']);

        // Create Warehouse record for pincode lookup
        Warehouse::query()->create([
            'warehouse_id'      => '1',
            'address_title'     => 'Custom Hub',
            'name'              => 'Hub Operator',
            'phone'             => '9876543210',
            'email'             => 'operator@gmail.com',
            'address_line_one'  => 'Street 10',
            'pin_code'          => '411001',
            'user_id'           => $user->id
        ]);

        // 2nd Attempt (Retry): Re-uses ship_id and reference_id, skips Push Order API, sends ship_id in Assign Courier payload
        $retryResult = $service->generateWaybill($partner, $bookingParams, $order);

        // Verify retry succeeded
        $this->assertTrue($retryResult['success'], 'Retry failed with message: ' . ($retryResult['message'] ?? ''));
        $this->assertEquals('AWB-SM-998877', $retryResult['awb']);

        // Verify order shipment_status transitioned from draft to booked
        $order->refresh();
        $this->assertEquals('booked', $order->shipment_status);
        $this->assertEquals('SHIP-SM-888', $order->ship_id);
        $this->assertEquals('REF-SM-12345', $order->reference_id);

        // Verify assign-courier payload sent ship_id (SHIP-SM-888)
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if ($request->url() === 'https://api.shipmozo.com/v1/assign-courier') {
                return $request['order_id'] === 'SHIP-SM-888' && $request['courier_id'] == 42;
            }
            return true;
        });

        // Verify schedule-pickup payload sent ship_id (SHIP-SM-888)
        Http::assertSent(function (\Illuminate\Http\Client\Request $request) {
            if ($request->url() === 'https://api.shipmozo.com/v1/schedule-pickup') {
                return $request['order_id'] === 'SHIP-SM-888';
            }
            return true;
        });
    }
}
