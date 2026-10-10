<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderColumnFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_section_has_courier_partner_filter_and_no_label_or_shipment_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('orders.index'));

        $response->assertOk();
        // Top filter bar has courier partner select
        $response->assertSee('name="courier_partner"', false);
        // Top filter bar does NOT have label select
        $response->assertDontSee('<select name="printing_status"', false);

        // Column header cells have dropdown filters
        $response->assertSee('id="label-filter-btn"', false);
        $response->assertSee('id="label-filter-menu"', false);
        $response->assertSee('id="shipment-filter-btn"', false);
        $response->assertSee('id="shipment-filter-menu"', false);
    }

    public function test_filter_by_courier_partner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-BLUE-1',
            'courier_name' => 'Bluedart',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-MARUTI-2',
            'courier_name' => 'Shree Maruti',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-AMAZON-3',
            'courier_name' => 'Amazon ATS 2KG',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-DELHIVERY-4',
            'courier_name' => 'Delhivery Surface',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-UNBOOKED-5',
            'courier_name' => null,
            'awb_number' => null,
        ]);

        // 1. Verify dropdown options do NOT include sub-courier 'Amazon ATS 2KG'
        $indexResponse = $this->actingAs($admin)->get(route('orders.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee('<option value="Amazon ATS 2KG"', false);
        $indexResponse->assertSee('<option value="Bluedart"', false);
        $indexResponse->assertSee('<option value="Shipmozo"', false);
        $indexResponse->assertSee('<option value="Shree Maruti"', false);

        // 2. Filter by Bluedart
        $blueResponse = $this->actingAs($admin)->get(route('orders.index', ['courier_partner' => 'Bluedart']));
        $blueResponse->assertOk();
        $blueResponse->assertSee('ORD-BLUE-1');
        $blueResponse->assertDontSee('ORD-MARUTI-2');
        $blueResponse->assertDontSee('ORD-AMAZON-3');
        $blueResponse->assertDontSee('ORD-DELHIVERY-4');
        $blueResponse->assertDontSee('ORD-UNBOOKED-5');

        // 3. Filter by Shree Maruti
        $marutiResponse = $this->actingAs($admin)->get(route('orders.index', ['courier_partner' => 'Shree Maruti']));
        $marutiResponse->assertOk();
        $marutiResponse->assertSee('ORD-MARUTI-2');
        $marutiResponse->assertDontSee('ORD-BLUE-1');
        $marutiResponse->assertDontSee('ORD-AMAZON-3');
        $marutiResponse->assertDontSee('ORD-DELHIVERY-4');
        $marutiResponse->assertDontSee('ORD-UNBOOKED-5');

        // 4. Filter by Shipmozo -> matches all other couriers (Amazon ATS, Delhivery, etc.)
        $mozoResponse = $this->actingAs($admin)->get(route('orders.index', ['courier_partner' => 'Shipmozo']));
        $mozoResponse->assertOk();
        $mozoResponse->assertSee('ORD-AMAZON-3');
        $mozoResponse->assertSee('ORD-DELHIVERY-4');
        $mozoResponse->assertDontSee('ORD-BLUE-1');
        $mozoResponse->assertDontSee('ORD-MARUTI-2');
        $mozoResponse->assertDontSee('ORD-UNBOOKED-5');
    }

    public function test_filter_by_label_status_array(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-GEN-1',
            'printing_status' => 'generated',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-PRN-2',
            'printing_status' => 'printed',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-NOT-3',
            'printing_status' => 'not_printed',
        ]);

        $response = $this->actingAs($admin)->get(route('orders.index', [
            'printing_statuses' => ['generated', 'printed'],
        ]));

        $response->assertOk();
        $response->assertSee('ORD-GEN-1');
        $response->assertSee('ORD-PRN-2');
        $response->assertDontSee('ORD-NOT-3');
    }

    public function test_filter_by_shipment_status_array(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-DEL-1',
            'shipment_status' => 'delivered',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-TRA-2',
            'shipment_status' => 'in_transit',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-CAN-3',
            'shipment_status' => 'cancelled',
        ]);

        $response = $this->actingAs($admin)->get(route('orders.index', [
            'shipment_statuses' => ['delivered', 'in_transit'],
        ]));

        $response->assertOk();
        $response->assertSee('ORD-DEL-1');
        $response->assertSee('ORD-TRA-2');
        $response->assertDontSee('ORD-CAN-3');
    }

    public function test_column_filter_dropdowns_display_status_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Create 2 delivered, 1 in_transit
        Order::factory()->count(2)->create(['shipment_status' => 'delivered', 'printing_status' => 'printed']);
        Order::factory()->count(1)->create(['shipment_status' => 'in_transit', 'printing_status' => 'generated']);

        $response = $this->actingAs($admin)->get(route('orders.index'));

        $response->assertOk();
        // Check that view received counts
        $response->assertViewHas('shipmentStatusCounts');
        $response->assertViewHas('labelStatusCounts');
        $response->assertViewHas('totalOrderCount', 3);

        $shipmentCounts = $response->viewData('shipmentStatusCounts');
        $this->assertSame(2, $shipmentCounts['delivered']);
        $this->assertSame(1, $shipmentCounts['in_transit']);
        $this->assertSame(0, $shipmentCounts['cancelled']);

        $labelCounts = $response->viewData('labelStatusCounts');
        $this->assertSame(2, $labelCounts['printed']);
        $this->assertSame(1, $labelCounts['generated']);
        $this->assertSame(0, $labelCounts['not_printed']);
    }

    public function test_top_section_has_date_filter_after_courier_partner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('id="date-filter-btn"', false);
        $response->assertSee('id="date-filter-menu"', false);
        $response->assertSee('Filter By Date', false);
        $response->assertSee('id="modal-from-date"', false);
        $response->assertSee('id="modal-to-date"', false);

        // Verify date filter button is placed after courier_partner
        $content = $response->getContent();
        $courierPos = strpos($content, 'name="courier_partner"');
        $datePos = strpos($content, 'id="date-filter-btn"');

        $this->assertNotFalse($courierPos);
        $this->assertNotFalse($datePos);
        $this->assertGreaterThan($courierPos, $datePos);
    }

    public function test_filter_orders_by_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-DATE-TODAY',
            'order_date' => '2026-10-06 10:00:00',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-DATE-OTHER',
            'order_date' => '2026-10-01 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('orders.index', ['date' => '2026-10-06']));

        $response->assertOk();
        $response->assertSee('ORD-DATE-TODAY');
        $response->assertDontSee('ORD-DATE-OTHER');
        $response->assertSee('Date: 2026-10-06');
    }

    public function test_filter_orders_by_date_range(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-IN-RANGE',
            'order_date' => '2026-10-05 10:00:00',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-BEFORE-RANGE',
            'order_date' => '2026-09-28 10:00:00',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-AFTER-RANGE',
            'order_date' => '2026-10-15 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('orders.index', [
            'from_date' => '2026-10-01',
            'to_date' => '2026-10-08',
        ]));

        $response->assertOk();
        $response->assertSee('ORD-IN-RANGE');
        $response->assertDontSee('ORD-BEFORE-RANGE');
        $response->assertDontSee('ORD-AFTER-RANGE');
        $response->assertSee('Date: 2026-10-01 to 2026-10-08');
    }

    public function test_search_orders_by_awb_phone_and_city(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Order::factory()->create([
            'order_number' => 'ORD-TARGET-AWB',
            'awb_number' => 'AWB987654321',
            'customer_phone' => '9111111111',
            'city' => 'Delhi',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-TARGET-PHONE',
            'awb_number' => 'AWB111111111',
            'customer_phone' => '9876543210',
            'city' => 'Mumbai',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-TARGET-CITY',
            'awb_number' => 'AWB222222222',
            'customer_phone' => '9222222222',
            'city' => 'Bangalore',
        ]);
        Order::factory()->create([
            'order_number' => 'ORD-OTHER',
            'awb_number' => 'AWB333333333',
            'customer_phone' => '9333333333',
            'city' => 'Kolkata',
        ]);

        // 1. Search by AWB
        $awbRes = $this->actingAs($admin)->get(route('orders.index', ['search' => '987654321']));
        $awbRes->assertOk();
        $awbRes->assertSee('ORD-TARGET-AWB');
        $awbRes->assertDontSee('ORD-TARGET-CITY');
        $awbRes->assertDontSee('ORD-OTHER');

        // 2. Search by Phone
        $phoneRes = $this->actingAs($admin)->get(route('orders.index', ['search' => '9876543210']));
        $phoneRes->assertOk();
        $phoneRes->assertSee('ORD-TARGET-PHONE');
        $phoneRes->assertDontSee('ORD-TARGET-CITY');
        $phoneRes->assertDontSee('ORD-OTHER');

        // 3. Search by City
        $cityRes = $this->actingAs($admin)->get(route('orders.index', ['search' => 'Bangalore']));
        $cityRes->assertOk();
        $cityRes->assertSee('ORD-TARGET-CITY');
        $cityRes->assertDontSee('ORD-TARGET-AWB');
        $cityRes->assertDontSee('ORD-OTHER');
    }

    public function test_quick_sort_dropdown_orders_by_order_id_date_and_age(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Check dropdown presence
        $indexRes = $this->actingAs($admin)->get(route('orders.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('name="sort"', false);
        $indexRes->assertSee("selectSortOption('date_desc')", false);
        $indexRes->assertSee("selectSortOption('order_asc')", false);
        $indexRes->assertSee("selectSortOption('age_desc')", false);

        // Create 2 test orders with distinct dates and numbers
        $ordA = Order::factory()->create([
            'order_number' => 'ORD-AAA',
            'order_date' => '2026-10-01 10:00:00',
        ]);
        $ordZ = Order::factory()->create([
            'order_number' => 'ORD-ZZZ',
            'order_date' => '2026-10-07 10:00:00',
        ]);

        // Test Order ID Ascending
        $resAsc = $this->actingAs($admin)->get(route('orders.index', ['sort' => 'order_asc']));
        $resAsc->assertOk();
        $resAsc->assertSee('Sort: Order ID: A → Z');
        $posA = strpos($resAsc->getContent(), 'ORD-AAA');
        $posZ = strpos($resAsc->getContent(), 'ORD-ZZZ');
        $this->assertLessThan($posZ, $posA);

        // Test Order ID Descending
        $resDesc = $this->actingAs($admin)->get(route('orders.index', ['sort' => 'order_desc']));
        $resDesc->assertOk();
        $resDesc->assertSee('Sort: Order ID: Z → A');
        $posA = strpos($resDesc->getContent(), 'ORD-AAA');
        $posZ = strpos($resDesc->getContent(), 'ORD-ZZZ');
        $this->assertLessThan($posA, $posZ);

        // Test Date Oldest First (date_asc)
        $resDateAsc = $this->actingAs($admin)->get(route('orders.index', ['sort' => 'date_asc']));
        $resDateAsc->assertOk();
        $resDateAsc->assertSee('Sort: Date: Oldest first');
        $posA = strpos($resDateAsc->getContent(), 'ORD-AAA');
        $posZ = strpos($resDateAsc->getContent(), 'ORD-ZZZ');
        $this->assertLessThan($posZ, $posA);

        // Test Age Ascending & Descending with manifested orders
        $project = \App\Models\Project::factory()->create();
        $manifestYoung = \App\Models\Manifest::create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'status' => 'manifested',
            'manifested_at' => now()->subDay(),
        ]);
        $manifestOld = \App\Models\Manifest::create([
            'project_id' => $project->id,
            'created_by' => $admin->id,
            'status' => 'manifested',
            'manifested_at' => now()->subDays(5),
        ]);

        $ordYoung = Order::factory()->create([
            'order_number' => 'ORD-AGE-1DAY',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifestYoung->id,
            'project_id' => $project->id,
        ]);
        $ordOld = Order::factory()->create([
            'order_number' => 'ORD-AGE-5DAYS',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifestOld->id,
            'project_id' => $project->id,
        ]);

        // Age (Lowest first) -> ORD-AGE-1DAY before ORD-AGE-5DAYS
        $resAgeAsc = $this->actingAs($admin)->get(route('orders.index', ['sort' => 'age_asc']));
        $resAgeAsc->assertOk();
        $resAgeAsc->assertSee('Sort: Age: Lowest first');
        $posYoung = strpos($resAgeAsc->getContent(), 'ORD-AGE-1DAY');
        $posOld = strpos($resAgeAsc->getContent(), 'ORD-AGE-5DAYS');
        $this->assertLessThan($posOld, $posYoung);

        // Age (Highest first) -> ORD-AGE-5DAYS before ORD-AGE-1DAY
        $resAgeDesc = $this->actingAs($admin)->get(route('orders.index', ['sort' => 'age_desc']));
        $resAgeDesc->assertOk();
        $resAgeDesc->assertSee('Sort: Age: Highest first');
        $posYoung = strpos($resAgeDesc->getContent(), 'ORD-AGE-1DAY');
        $posOld = strpos($resAgeDesc->getContent(), 'ORD-AGE-5DAYS');
        $this->assertLessThan($posYoung, $posOld);
    }

    public function test_search_box_matches_full_awb_even_when_only_in_shipment_logs_or_with_spaces(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Order where awb is stored ONLY in shipmentLogs, not on orders table
        $orderLogOnly = Order::factory()->create([
            'order_number' => 'ORD-LOG-AWB',
            'awb_number' => null,
            'customer_phone' => '9111111111',
            'city' => 'Delhi',
        ]);
        $orderLogOnly->shipmentLogs()->create([
            'shipment_status' => 'booked',
            'tracking_number' => '53690851395',
            'courier_name' => 'Blue Dart',
        ]);

        $orderOther = Order::factory()->create([
            'order_number' => 'ORD-OTHER-99',
            'awb_number' => null,
            'customer_phone' => '9888888888',
            'city' => 'Mumbai',
        ]);

        // 1. Search by exact full 11-digit AWB
        $resFull = $this->actingAs($admin)->get(route('orders.index', ['search' => '53690851395']));
        $resFull->assertOk();
        $resFull->assertSee('ORD-LOG-AWB');
        $resFull->assertDontSee('ORD-OTHER-99');

        // 2. Search by AWB with spaces (e.g. copied from tracking portal: "5369 0851 395")
        $resSpaced = $this->actingAs($admin)->get(route('orders.index', ['search' => '5369 0851 395']));
        $resSpaced->assertOk();
        $resSpaced->assertSee('ORD-LOG-AWB');
        $resSpaced->assertDontSee('ORD-OTHER-99');
    }
}
