<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class OrderImportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser(['email' => 'admin@example.com']);

        $this->project = $this->createProject([
            'name' => 'Spring Collection',
            'code' => 'SP-001',
            'client_name' => 'Acme Stores',
            'status' => 'active',
            'amount' => 150.00,
        ]);
    }

    public function test_it_imports_orders_from_a_csv_file(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,customer_email,amount,length,width,height,weight',
            'ORD-1001,Jane Doe,9876543210,123 Green Avenue,Mumbai,400001,2026-07-01,jane@example.com,115.50,10,10,10,500',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-1001',
            'customer_name' => 'Jane Doe',
            'customer_phone' => '9876543210',
            'shipping_address' => '123 Green Avenue',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'customer_email' => 'jane@example.com',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);
    }

    public function test_it_imports_orders_when_dimensions_and_weight_are_omitted(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-NO-DIM,John Smith,9123456780,456 Blue Road,Pune,411001,05-09-2026',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('orders_no_dim.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'project_id' => $this->project->id,
            'order_number' => 'ORD-NO-DIM',
            'customer_name' => 'John Smith',
            'customer_phone' => '9123456780',
            'shipping_address' => '456 Blue Road',
            'city' => 'Pune',
            'pincode' => '411001',
            'length' => 0,
            'width' => 0,
            'height' => 0,
            'weight' => 0,
        ]);

        $order = Order::query()->where('order_number', 'ORD-NO-DIM')->firstOrFail();
        $this->assertEquals('2026-09-05', $order->order_date->toDateString());
    }

    public function test_it_rejects_csv_files_missing_required_headers(): void
    {
        $csv = "customer_name,customer_email\nJane Doe,jane@example.com";

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad-orders.csv', $csv),
        ]);

        $response->assertSessionHasErrors('csv_file');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_validates_and_rejects_invalid_contact_phone_number(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-BAD-PHONE,Alice,12345,789 Park Street,Delhi,110001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad_phone.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');
        $response->assertSessionHas('error');

        $valData = session('validation_import_error');
        $this->assertEquals(1, $valData['count']);
        $this->assertStringContainsString('Contact phone', $valData['errors'][0]['errors'][0]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_validates_and_rejects_missing_shipping_address(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-NO-ADDR,Bob,9876543210,,Delhi,110001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('no_addr.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertEquals(1, $valData['count']);
        $this->assertContains('Shipping address is required.', $valData['errors'][0]['errors']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_validates_and_rejects_invalid_pincode(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-BAD-PIN,Charlie,9876543210,123 Main Rd,Delhi,4001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad_pin.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertStringContainsString('Pincode', $valData['errors'][0]['errors'][0]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_validates_and_rejects_invalid_order_date(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-BAD-DATE,David,9876543210,123 Main Rd,Delhi,110001,invalid-date-string',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad_date.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertStringContainsString('Order date', $valData['errors'][0]['errors'][0]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_sanitizes_contact_phone_prefixes(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,contact,address,city,pin,date',
            'ORD-PRE-1,User One,+91 98765 43210,Street 1,Delhi,110001,2026-09-01',
            'ORD-PRE-2,User Two,09876543211,Street 2,Delhi,110002,01/09/2026',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('phone_prefixes.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-PRE-1',
            'customer_phone' => '9876543210',
        ]);

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-PRE-2',
            'customer_phone' => '9876543211',
        ]);

        $order2 = Order::query()->where('order_number', 'ORD-PRE-2')->firstOrFail();
        $this->assertEquals('2026-09-01', $order2->order_date->toDateString());
    }

    public function test_it_halts_entire_import_when_any_row_fails_validation(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-VALID-1,Good User,9876543210,123 Main St,Mumbai,400001,2026-09-01',
            'ORD-INVALID-2,Bad User,12345,124 Main St,Mumbai,400001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('mixed_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_generates_and_downloads_error_files_with_error_status_and_details(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-OK,Good User,9876543210,123 Main St,Mumbai,400001,2026-09-01',
            'ORD-BAD,Bad User,999,124 Main St,Mumbai,400001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('mixed_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertArrayHasKey('xlsx_token', $valData);
        $this->assertArrayHasKey('csv_token', $valData);

        $xlsxResponse = $this->actingAs($this->user)->get(route('orders.download-import-errors', ['token' => $valData['xlsx_token']]));
        $xlsxResponse->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsxResponse->headers->get('Content-Type'));

        $csvResponse = $this->actingAs($this->user)->get(route('orders.download-import-errors', ['token' => $valData['csv_token']]));
        $csvResponse->assertOk();
        $this->assertEquals('text/csv; charset=UTF-8', $csvResponse->headers->get('Content-Type'));

        $content = $csvResponse->streamedContent();
        $this->assertStringContainsString('import_error_status', $content);
        $this->assertStringContainsString('import_error_details', $content);
        $this->assertStringContainsString('ERROR - CORRECTION NEEDED', $content);
        $this->assertStringContainsString('VALID', $content);
        $this->assertStringContainsString('ORD-BAD', $content);
    }

    public function test_it_successfully_reimports_corrected_csv_containing_error_status_columns(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,import_error_status,import_error_details',
            'ORD-REIMPORT-1,Alice Doe,9876543210,123 Green Ave,Mumbai,400001,2026-07-01,VALID,',
            'ORD-REIMPORT-2,Bob Smith,9876543211,456 Blue Road,Pune,411001,2026-07-02,ERROR - CORRECTION NEEDED,Phone was invalid',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('corrected_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-REIMPORT-1',
            'customer_phone' => '9876543210',
        ]);

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-REIMPORT-2',
            'customer_phone' => '9876543211',
        ]);

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_it_imports_orders_with_valid_alternate_phone(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,alternate_phone,shipping_address,city,pincode,order_date',
            'ORD-ALT-1,Alice Doe,9876543210,+91 98765 43211,123 Green Ave,Mumbai,400001,2026-07-01',
            'ORD-ALT-2,Bob Smith,9876543212,,456 Blue Road,Pune,411001,2026-07-02',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('alt_phone_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-ALT-1',
            'customer_phone' => '9876543210',
            'alternate_phone' => '9876543211',
        ]);

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-ALT-2',
            'customer_phone' => '9876543212',
            'alternate_phone' => null,
        ]);
    }

    public function test_it_validates_and_rejects_invalid_alternate_phone(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,alternate_contact,shipping_address,city,pincode,order_date',
            'ORD-BAD-ALT,Alice,9876543210,12345,789 Park Street,Delhi,110001,2026-09-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('bad_alt_phone.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertEquals(1, $valData['count']);
        $this->assertStringContainsString('Alternate phone', $valData['errors'][0]['errors'][0]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_rejects_csv_orders_with_weight_less_than_or_equal_to_100(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,weight',
            'ORD-LOW-WT,Alice Doe,9876543210,123 Green Avenue,Mumbai,400001,2026-07-01,100',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('low_weight_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('validation_import_error');

        $valData = session('validation_import_error');
        $this->assertEquals(1, $valData['count']);
        $this->assertStringContainsString('Weight must be greater than 100 grams', $valData['errors'][0]['errors'][0]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_it_accepts_csv_orders_with_weight_greater_than_100(): void
    {
        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date,weight',
            'ORD-VALID-WT,Bob Doe,9876543210,123 Green Avenue,Mumbai,400001,2026-07-01,150',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('valid_weight_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        $this->assertDatabaseHas('orders', [
            'order_number' => 'ORD-VALID-WT',
            'weight' => 150,
        ]);
    }

    public function test_it_rejects_malicious_error_token_for_download(): void
    {
        $response = $this->actingAs($this->user)->get(route('orders.download-import-errors', ['token' => '../secret.csv']));
        $response->assertNotFound();

        $response2 = $this->actingAs($this->user)->get(route('orders.download-import-errors', ['token' => 'bad_file.php']));
        $response2->assertNotFound();
    }

    public function test_it_exports_orders_to_csv_with_filters(): void
    {
        $project1 = $this->createProject([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Client A',
        ]);

        $project2 = $this->createProject([
            'name' => 'Project Beta',
            'code' => 'PB-001',
            'client_name' => 'Client B',
        ]);

        $this->createOrder([
            'project_id' => $project1->id,
            'order_number' => 'ORD-EXPORT-1',
            'customer_name' => 'John Doe',
            'order_date' => '2026-07-01',
            'shipment_status' => 'booked',
        ]);

        $this->createOrder([
            'project_id' => $project2->id,
            'order_number' => 'ORD-EXPORT-2',
            'customer_name' => 'Jane Smith',
            'order_date' => '2026-07-05',
            'shipment_status' => 'not_booked',
        ]);

        // Test 1: Export all
        $response = $this->actingAs($this->user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
        ]);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('ORD-EXPORT-1', $content);
        $this->assertStringContainsString('ORD-EXPORT-2', $content);
        $this->assertStringContainsString('John Doe', $content);
        $this->assertStringContainsString('Jane Smith', $content);

        // Test 2: Filter by project
        $responseProject = $this->actingAs($this->user)->post(route('orders.export-report'), [
            'project_id' => $project1->id,
            'shipment_status' => 'all',
        ]);
        $contentProject = $responseProject->streamedContent();
        $this->assertStringContainsString('ORD-EXPORT-1', $contentProject);
        $this->assertStringNotContainsString('ORD-EXPORT-2', $contentProject);

        // Test 3: Filter by status
        $responseStatus = $this->actingAs($this->user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'not_booked',
        ]);
        $contentStatus = $responseStatus->streamedContent();
        $this->assertStringNotContainsString('ORD-EXPORT-1', $contentStatus);
        $this->assertStringContainsString('ORD-EXPORT-2', $contentStatus);

        // Test 4: Filter by date range
        $responseDate = $this->actingAs($this->user)->post(route('orders.export-report'), [
            'project_id' => 'all',
            'shipment_status' => 'all',
            'start_date' => '2026-07-03',
            'end_date' => '2026-07-10',
        ]);
        $contentDate = $responseDate->streamedContent();
        $this->assertStringNotContainsString('ORD-EXPORT-1', $contentDate);
        $this->assertStringContainsString('ORD-EXPORT-2', $contentDate);
    }

    public function test_it_exports_selected_orders_via_bulk_action(): void
    {
        $project = $this->createProject([
            'name' => 'Project Gamma',
            'code' => 'PG-001',
            'client_name' => 'Client G',
        ]);

        $order1 = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-SEL-1',
            'customer_name' => 'A Alice',
            'order_date' => '2026-07-01',
            'shipment_status' => 'booked',
            'awb_number' => '26010200094360',
        ]);

        $order2 = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-SEL-2',
            'customer_name' => 'B Bob',
            'order_date' => '2026-07-01',
        ]);

        $order3 = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-SEL-3',
            'customer_name' => 'C Charlie',
            'order_date' => '2026-07-01',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'ids' => [$order1->id, $order3->id],
            'bulk_action' => 'export_selected',
        ]);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('ORD-SEL-1', $content);
        $this->assertStringNotContainsString('ORD-SEL-2', $content);
        $this->assertStringContainsString('ORD-SEL-3', $content);
        // Ensure numeric AWB is formatted to prevent Excel scientific notation
        $this->assertStringContainsString('26010200094360', $content);
        $this->assertStringContainsString('="', $content);
    }
}
