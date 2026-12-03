<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Models\User;
use App\Services\Contracts\ShipmentServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class OrderCrudAndManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser(['name' => 'Test Admin', 'email' => 'admin@example.com']);

        $this->project = $this->createProject([
            'name' => 'Green Plants Project',
            'code' => 'GPP-001',
            'client_name' => 'Flora Corp',
            'amount' => 499.00,
        ]);
    }

    public function test_it_creates_an_order_with_structured_address_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ADDR-001',
            'customer_name' => 'Rajesh Sharma',
            'customer_phone' => '9876543210',
            'address_line1' => 'Flat 502, Orchid Tower',
            'address_line2' => 'Kandivali West',
            'landmark' => 'Near Poisar Gymkhana',
            'city' => 'Mumbai',
            'pincode' => '400067',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 15.0,
            'width' => 12.0,
            'height' => 10.0,
            'weight' => 500,
            'amount' => 499.00,
            'items' => [
                [
                    'product_name' => 'Money Plant',
                    'sku' => 'PLANT-001',
                    'quantity' => 1,
                    'unit_price' => 499.00,
                    'line_total' => 499.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order = Order::query()->where('order_number', 'ORD-ADDR-001')->first();
        $this->assertNotNull($order);
        $this->assertEquals('Flat 502, Orchid Tower', $order->address_line1);
        $this->assertEquals('Kandivali West', $order->address_line2);
        $this->assertEquals('Near Poisar Gymkhana', $order->landmark);
        $this->assertEquals('Mumbai', $order->city);
        $this->assertEquals('400067', $order->pincode);

        // Verify formatted shipping address helper & auto-sync
        $this->assertStringContainsString('Flat 502, Orchid Tower', $order->formatted_shipping_address);
        $this->assertStringContainsString('Kandivali West', $order->formatted_shipping_address);
        $this->assertStringContainsString('Landmark: Near Poisar Gymkhana', $order->formatted_shipping_address);
        $this->assertStringContainsString('Flat 502, Orchid Tower', $order->shipping_address);
    }

    public function test_it_updates_an_order_address_fields(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ADDR-UPD',
            'customer_name' => 'Suresh Patel',
            'customer_phone' => '9876543210',
            'address_line1' => 'Old House 1',
            'address_line2' => 'Old Area',
            'landmark' => 'Old Landmark',
            'city' => 'Ahmedabad',
            'pincode' => '380001',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 300,
            'amount' => 350.00,
        ]);

        $response = $this->actingAs($this->user)->put(route('orders.update', $order), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ADDR-UPD',
            'customer_name' => 'Suresh Patel',
            'customer_phone' => '9876543210',
            'address_line1' => 'New Villa 42, Green Park',
            'address_line2' => 'SG Highway',
            'landmark' => 'Behind ISKCON Temple',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'order_date' => now()->toDateString(),
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 300,
            'amount' => 350.00,
            'items' => [
                [
                    'product_name' => 'Snake Plant',
                    'quantity' => 1,
                    'unit_price' => 350.00,
                    'line_total' => 350.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $order->refresh();
        $this->assertEquals('New Villa 42, Green Park', $order->address_line1);
        $this->assertEquals('SG Highway', $order->address_line2);
        $this->assertEquals('Behind ISKCON Temple', $order->landmark);
        $this->assertEquals('380015', $order->pincode);
    }

    public function test_it_imports_csv_with_structured_address_columns(): void
    {
        Storage::fake('local');

        $csvContent = implode("\n", [
            'order_number,customer_name,customer_phone,address_line1,address_line2,landmark,city,pincode,order_date',
            'ORD-CSV-ADDR-1,Anjali Verma,9876543210,B-304 Lake View Apt,Powai,Opposite IIT Main Gate,Mumbai,400076,2026-09-17',
        ]);

        $file = UploadedFile::fake()->createWithContent('orders_address.csv', $csvContent);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => $file,
        ]);

        $response->assertRedirect();

        $order = Order::query()->where('order_number', 'ORD-CSV-ADDR-1')->first();
        $this->assertNotNull($order);
        $this->assertEquals('B-304 Lake View Apt', $order->address_line1);
        $this->assertEquals('Powai', $order->address_line2);
        $this->assertEquals('Opposite IIT Main Gate', $order->landmark);
        $this->assertEquals('Mumbai', $order->city);
        $this->assertEquals('400076', $order->pincode);
        $this->assertStringContainsString('B-304 Lake View Apt', $order->shipping_address);
        $this->assertStringContainsString('Opposite IIT Main Gate', $order->shipping_address);
    }

    public function test_it_renders_structured_address_on_show_page(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-VIEW-TEST',
            'customer_name' => 'Pooja Hegde',
            'customer_phone' => '9876543210',
            'address_line1' => 'Flat 101, Blue Pearl',
            'address_line2' => 'Bandra West',
            'landmark' => 'Opp. Bandstand Promenade',
            'city' => 'Mumbai',
            'pincode' => '400050',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 400,
            'amount' => 500.00,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertStatus(200);
        $response->assertSee('Flat 101, Blue Pearl');
        $response->assertSee('Bandra West');
        $response->assertSee('Opp. Bandstand Promenade');
        $response->assertSee('Landmark:');
    }

    public function test_it_renders_structured_address_on_shipment_page(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SHIP-TEST',
            'customer_name' => 'Karan Malhotra',
            'customer_phone' => '9876543210',
            'address_line1' => 'House No 12, Palm Street',
            'address_line2' => 'Juhu Tara Road',
            'landmark' => 'Near JW Marriott',
            'city' => 'Mumbai',
            'pincode' => '400049',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 400,
            'amount' => 500.00,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.shipment.form', $order));

        $response->assertStatus(200);
        $response->assertSee('House No 12, Palm Street');
        $response->assertSee('Juhu Tara Road');
        $response->assertSee('Near JW Marriott');
    }

    public function test_sample_csv_download_includes_new_address_columns(): void
    {
        $response = $this->actingAs($this->user)->get(route('orders.download-sample'));

        $response->assertStatus(200);
        $content = $response->streamedContent();
        $this->assertStringContainsString('address_line1', $content);
        $this->assertStringContainsString('address_line2', $content);
        $this->assertStringContainsString('landmark', $content);
        $this->assertStringNotContainsString('shipping_address', $content);
    }

    public function test_export_selected_orders_includes_new_address_columns(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-EXP-ADDR',
            'customer_name' => 'Anita Desai',
            'customer_phone' => '9876543210',
            'address_line1' => 'Plot 88, Sunrise Enclave',
            'address_line2' => 'Sector 21',
            'landmark' => 'Opp Community Center',
            'city' => 'Gurgaon',
            'pincode' => '122016',
            'order_date' => '2026-09-17',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 500,
            'amount' => 600.00,
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'ids' => [$order->id],
            'bulk_action' => 'export_selected',
        ]);

        $response->assertStatus(200);
        $content = $response->streamedContent();
        $lines = array_values(array_filter(explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $content)))));
        $this->assertStringContainsString('Shipping Address', $lines[0]);
        $this->assertStringNotContainsString('Address Line 1', $lines[0]);
        $this->assertStringNotContainsString('Address Line 2', $lines[0]);
        $this->assertStringNotContainsString('Landmark', $lines[0]);
        $this->assertStringContainsString('Plot 88, Sunrise Enclave, Sector 21, Landmark: Opp Community Center', $content);
    }

    public function test_shipping_label_sheet_renders_address_lines_and_landmark(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-LABEL-TEST',
            'customer_name' => 'Vikram Seth',
            'customer_phone' => '9876543210',
            'address_line1' => 'B-12, Green Glen Layout',
            'address_line2' => 'Bellandur',
            'landmark' => 'Near Eco Space',
            'city' => 'Bengaluru',
            'pincode' => '560103',
            'order_date' => '2026-09-17',
            'status' => 'confirmed',
            'shipment_status' => 'booked',
            'courier_name' => 'BlueDart',
            'awb_number' => 'BD123456789',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 500,
            'amount' => 750.00,
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'print_labels',
        ]);

        $response->assertStatus(200);
        $response->assertSee('B-12, Green Glen Layout');
        $response->assertSee('Bellandur');
        $response->assertSee('Landmark: Near Eco Space');
        $response->assertSee('Bengaluru');
        $response->assertSee('560103');
        $response->assertSee('98765*****');
        $response->assertDontSee('9876543210');
    }

    public function test_single_order_is_permanently_deleted_from_database(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-001',
            'customer_name' => 'John Doe',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Jade Plant',
            'quantity' => 2,
            'unit_price' => 150,
            'line_total' => 300,
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('orders.destroy', $order));

        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('status', 'order-deleted');

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
        $this->assertSame(0, DB::table('orders')->where('id', $order->id)->count());
    }

    public function test_bulk_delete_via_bulk_action_permanently_deletes_all_selected_orders(): void
    {
        $order1 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-001',
            'customer_name' => 'Alice',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $order2 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-002',
            'customer_name' => 'Bob',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.bulk-action'), [
                'ids' => [$order1->id, $order2->id],
                'bulk_action' => 'delete',
            ]);

        $response->assertSessionHas('status', 'bulk-orders-deleted');
        $response->assertSessionHas('bulk_count', 2);

        $this->assertDatabaseMissing('orders', ['id' => $order1->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order2->id]);
        $this->assertSame(0, DB::table('orders')->whereIn('id', [$order1->id, $order2->id])->count());
    }

    public function test_bulk_destroy_permanently_deletes_orders(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-BULK-003',
            'customer_name' => 'Charlie',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.bulk-delete'), [
                'ids' => [$order->id],
            ]);

        $response->assertSessionHas('status', 'orders-deleted');
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertSame(0, DB::table('orders')->where('id', $order->id)->count());
    }

    public function test_check_duplicate_api_detects_existing_order_number(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-EXISTING-101',
            'customer_name' => 'Alice Green',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('orders.check-duplicate', ['order_number' => 'ORD-EXISTING-101']));

        $response->assertOk();
        $response->assertJson([
            'exists' => true,
            'order' => [
                'order_number' => 'ORD-EXISTING-101',
                'customer_name' => 'Alice Green',
            ],
        ]);

        $nonExisting = $this->actingAs($this->user)
            ->getJson(route('orders.check-duplicate', ['order_number' => 'ORD-UNIQUE-999']));

        $nonExisting->assertOk();
        $nonExisting->assertJson(['exists' => false]);
    }

    public function test_single_order_creation_fails_when_order_number_is_duplicate(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DUP-001',
            'customer_name' => 'Existing Customer',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-DUP-001',
                'customer_name' => 'New Customer',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 500,
                'items' => [
                    [
                        'product_name' => 'Snake Plant',
                        'sku' => 'SP-01',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('order_number');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_csv_import_fails_and_alerts_when_csv_contains_in_file_duplicate_order_numbers(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,length,width,height,weight',
            'ORD-CSV-DUP,Customer One,9876543210,123 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
            'ORD-CSV-DUP,Customer Two,9876543211,124 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('dup_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('duplicate_import_error');
        $response->assertSessionHas('error');

        $dupData = session('duplicate_import_error');
        $this->assertContains('ORD-CSV-DUP', $dupData['file_duplicates']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_csv_import_fails_and_alerts_when_orders_already_exist_in_database(): void
    {
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-ALREADY-IN-DB',
            'customer_name' => 'Existing User',
            'customer_phone' => '9876543210',
            'shipping_address' => '123 Main St',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-01',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10, 'width' => 10, 'height' => 10, 'weight' => 500,
            'amount' => 250,
        ]);

        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,length,width,height,weight',
            'ORD-ALREADY-IN-DB,New User,9876543210,123 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
            'ORD-NEW-UNIQUE,Another User,9876543212,125 Main St,Mumbai,400001,2026-09-01,10,10,10,500',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('import_with_db_dup.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('duplicate_import_error');

        $dupData = session('duplicate_import_error');
        $this->assertContains('ORD-ALREADY-IN-DB', $dupData['db_duplicates']);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-NEW-UNIQUE']);
    }

    public function test_single_order_creation_fails_when_weight_is_less_than_or_equal_to_100(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-LOW-WT-001',
                'customer_name' => 'Low Weight Test',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 100,
                'items' => [
                    [
                        'product_name' => 'Rose Plant',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertSessionHasErrors(['weight']);
        $this->assertDatabaseMissing('orders', ['order_number' => 'ORD-LOW-WT-001']);
    }

    public function test_single_order_creation_succeeds_when_weight_is_greater_than_100(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('orders.store'), [
                'project_id' => $this->project->id,
                'order_number' => 'ORD-GOOD-WT-001',
                'customer_name' => 'Good Weight Test',
                'order_date' => '2026-09-07',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
                'amount' => 250,
                'length' => 10,
                'width' => 10,
                'height' => 10,
                'weight' => 250,
                'items' => [
                    [
                        'product_name' => 'Rose Plant',
                        'quantity' => 1,
                        'unit_price' => 250,
                        'line_total' => 250,
                    ],
                ],
            ]);

        $response->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', ['order_number' => 'ORD-GOOD-WT-001', 'weight' => 250]);
    }

    public function test_order_creation_with_custom_status(): void
    {
        $response = $this->actingAs($this->user)->post(route('orders.store'), [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-CUST-ST-1',
            'customer_name' => 'Test Customer',
            'customer_phone' => '9876543210',
            'address_line1' => 'Plot 44',
            'city' => 'Pune',
            'pincode' => '411028',
            'order_date' => now()->toDateString(),
            'status' => 'confirmed',
            'shipment_status' => 'not_booked',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 250,
            'amount' => 500,
            'items' => [
                [
                    'product_name' => 'Jade Plant',
                    'quantity' => 1,
                    'unit_price' => 500,
                    'line_total' => 500,
                ],
            ],
        ]);

        $response->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-CUST-ST-1',
            'status' => 'confirmed',
        ]);
    }

    public function test_order_show_view_renders_editable_status_selector(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-002',
            'customer_name' => 'Bob Smith',
            'customer_phone' => '9876543211',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 202, Oak Ridge',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.show', $order));

        $response->assertOk();
        $response->assertSee('id="order-status-quick-form"', false);
        $response->assertSee('id="order_status_select"', false);
        $response->assertSee('value="pending"', false);
        $response->assertSee('value="processing"', false);
        $response->assertSee('value="completed"', false);
        $response->assertSee('value="cancelled"', false);
    }

    public function test_manual_status_update_via_patch_request(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-003',
            'customer_name' => 'Charlie Brown',
            'customer_phone' => '9876543212',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 303, Maple View',
            'city' => 'Bangalore',
            'pincode' => '560001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        // JSON / AJAX request
        $jsonResponse = $this->actingAs($this->user)->patchJson(route('orders.status.update', $order), [
            'status' => 'processing',
        ]);

        $jsonResponse->assertOk();
        $jsonResponse->assertJson([
            'success' => true,
            'status' => 'processing',
        ]);

        $this->assertEquals('processing', $order->fresh()->status);

        // Standard HTTP redirect request
        $redirectResponse = $this->actingAs($this->user)->patch(route('orders.status.update', $order), [
            'status' => 'completed',
        ]);

        $redirectResponse->assertRedirect();
        $this->assertEquals('completed', $order->fresh()->status);
    }

    public function test_shipment_status_progression_auto_updates_order_status(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-004',
            'customer_name' => 'Diana Prince',
            'customer_phone' => '9876543213',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 404, Themyscira Bay',
            'city' => 'Delhi',
            'pincode' => '110001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $shipmentService = app(ShipmentServiceInterface::class);

        // 1. When shipment moves to 'booked' -> order status automatically becomes 'processing'
        $shipmentService->updateStatus($order, 'booked', 'Booked courier');
        $this->assertEquals('processing', $order->fresh()->status);
        $this->assertEquals('booked', $order->fresh()->shipment_status);

        // 2. When shipment moves to 'manifested' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'manifested', 'Manifested handover');
        $this->assertEquals('processing', $order->fresh()->status);
        $this->assertEquals('manifested', $order->fresh()->shipment_status);

        // 3. When shipment moves to 'in_transit' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'in_transit', 'In transit');
        $this->assertEquals('processing', $order->fresh()->status);

        // 4. When shipment moves to 'ofd' -> order status remains 'processing'
        $shipmentService->updateStatus($order->fresh(), 'ofd', 'Out for delivery');
        $this->assertEquals('processing', $order->fresh()->status);

        // 5. When shipment moves to 'delivered' -> order status automatically becomes 'completed'
        $shipmentService->updateStatus($order->fresh(), 'delivered', 'Parcel delivered');
        $this->assertEquals('completed', $order->fresh()->status);
        $this->assertEquals('delivered', $order->fresh()->shipment_status);
    }

    public function test_cancelling_shipment_booking_reverts_order_status_to_pending(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-005',
            'customer_name' => 'Edward Nigma',
            'customer_phone' => '9876543214',
            'order_date' => now()->toDateString(),
            'status' => 'processing',
            'shipment_status' => 'booked',
            'courier_name' => 'Blue Dart',
            'awb_number' => '12345678901',
            'printing_status' => 'generated',
            'address_line1' => 'Flat 505, Gotham Plaza',
            'city' => 'Pune',
            'pincode' => '411001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        // Cancel shipment booking via ShipmentController endpoint
        $response = $this->actingAs($this->user)->postJson('/api/shipments/cancel', [
            'order_id' => $order->id,
            'reason' => 'Need to change courier service',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $fresh = $order->fresh();
        $this->assertEquals('cancelled', $fresh->shipment_status);
        // Order itself must NOT be cancelled; it reverts to pending for rebooking
        $this->assertEquals('pending', $fresh->status);
    }

    public function test_order_status_update_validates_and_persists_properly(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-TEST-006',
            'customer_name' => 'Frank Castle',
            'customer_phone' => '9876543215',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'address_line1' => 'Flat 606, Safe House',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'length' => 10,
            'width' => 10,
            'height' => 10,
            'weight' => 500,
            'amount' => 500,
        ]);

        $invalidResponse = $this->actingAs($this->user)->patchJson(route('orders.status.update', $order), [
            'status' => 'invalid_status_value',
        ]);
        $invalidResponse->assertUnprocessable();

        $validResponse = $this->actingAs($this->user)->patchJson(route('orders.status.update', $order), [
            'status' => 'completed',
        ]);
        $validResponse->assertOk();
        $validResponse->assertJson([
            'success' => true,
            'status' => 'completed',
        ]);

        $this->assertEquals('completed', $order->fresh()->status);
    }
}
