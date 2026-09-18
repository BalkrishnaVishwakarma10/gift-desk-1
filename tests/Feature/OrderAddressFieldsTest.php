<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class OrderAddressFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->project = Project::query()->create([
            'name' => 'Green Plants Project',
            'code' => 'GPP-001',
            'client_name' => 'Flora Corp',
            'status' => 'active',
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
        $this->assertStringContainsString('Address Line 1', $content);
        $this->assertStringContainsString('Address Line 2', $content);
        $this->assertStringContainsString('Landmark', $content);
        $this->assertStringContainsString('Plot 88, Sunrise Enclave', $content);
        $this->assertStringContainsString('Sector 21', $content);
        $this->assertStringContainsString('Opp Community Center', $content);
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
    }
}
