<?php

declare(strict_types=1);

namespace Tests\Feature\System;

use App\Logging\BoundedLinesStreamHandler;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use App\Services\Logging\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ActivityLogAndMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser(['name' => 'Log Admin', 'email' => 'logadmin@example.com']);

        $this->project = $this->createProject([
            'name' => 'Corporate Diwali Gifting',
            'code' => 'CD-2026',
            'client_name' => 'TechCorp',
            'amount' => 500.00,
        ]);
    }

    public function test_csv_import_creates_single_consolidated_batch_activity_log(): void
    {
        // Clear any setup activity logs
        ActivityLog::query()->truncate();

        $csv = implode("\n", [
            'order_number,customer_name,customer_phone,shipping_address,city,pincode,order_date',
            'ORD-BATCH-1,Alice Green,9876543210,123 Main St,Mumbai,400001,2026-09-12',
            'ORD-BATCH-2,Bob White,9876543211,124 Main St,Mumbai,400001,2026-09-12',
            'ORD-BATCH-3,Charlie Brown,9876543212,125 Main St,Mumbai,400001,2026-09-12',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.import'), [
            'project_id' => $this->project->id,
            'csv_file' => UploadedFile::fake()->createWithContent('diwali_orders.csv', $csv),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'orders-imported');

        // Verify 3 orders were created in database
        $this->assertSame(3, Order::query()->where('project_id', $this->project->id)->count());

        // Verify that individual model create logs were suppressed and exactly 1 import activity log was created
        $importLogs = ActivityLog::query()->where('module', 'orders')->get();
        $this->assertCount(1, $importLogs);

        $log = $importLogs->first();
        $this->assertSame('import', $log->action);
        $this->assertSame('success', $log->status);
        $this->assertSame(3, $log->metadata['imported_count']);
        $this->assertSame('diwali_orders.csv', $log->metadata['file_name']);
        $this->assertSame('Corporate Diwali Gifting', $log->metadata['project_name']);
        $this->assertStringContainsString('Imported 3 orders for project', $log->summary);
    }

    public function test_without_auditing_suppresses_model_listeners(): void
    {
        ActivityLog::query()->truncate();

        ActivityLogger::withoutAuditing(function () {
            Order::query()->create([
                'project_id' => $this->project->id,
                'order_number' => 'ORD-SILENT-1',
                'customer_name' => 'Silent Order',
                'customer_phone' => '9876543210',
                'shipping_address' => 'Silent Address',
                'city' => 'Mumbai',
                'pincode' => '400001',
                'order_date' => '2026-09-12',
                'status' => 'pending',
                'shipment_status' => 'not_booked',
            ]);
        });

        // No activity log should have been created
        $this->assertSame(0, ActivityLog::query()->count());

        // Auditing should be re-enabled after callback
        $this->assertTrue(ActivityLogger::isAuditingEnabled());

        // Creating outside withoutAuditing records log
        Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-AUDITED-1',
            'customer_name' => 'Audited Order',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Audited Address',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $this->assertSame(1, ActivityLog::query()->where('action', 'create')->count());
    }

    public function test_order_update_distills_diff_and_generates_human_summary(): void
    {
        ActivityLog::query()->truncate();

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DIFF-10',
            'customer_name' => 'Diff Customer',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Old Address',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'weight' => 1.0,
        ]);

        ActivityLog::query()->truncate();

        // Updating only untracked fields (status and weight) should NOT create an activity log
        $order->update([
            'status' => 'confirmed',
            'weight' => 2.5,
        ]);

        $this->assertNull(ActivityLog::query()->where('module', 'orders')->where('action', 'update')->first());

        // Updating tracked fields (name, phone, address, order_date) SHOULD create an activity log
        $order->update([
            'customer_name' => 'Updated Customer Name',
            'shipping_address' => 'New Shipping Address 456',
        ]);

        $updateLog = ActivityLog::query()->where('module', 'orders')->where('action', 'update')->first();
        $this->assertNotNull($updateLog);

        // Previous and New values should only contain the changed tracked fields
        $this->assertArrayHasKey('customer_name', $updateLog->previous_value);
        $this->assertArrayHasKey('shipping_address', $updateLog->previous_value);
        $this->assertArrayNotHasKey('status', $updateLog->previous_value);
        $this->assertArrayNotHasKey('weight', $updateLog->previous_value);
        $this->assertArrayNotHasKey('created_at', $updateLog->previous_value);

        $this->assertSame('Diff Customer', $updateLog->previous_value['customer_name']);
        $this->assertSame('Updated Customer Name', $updateLog->new_value['customer_name']);

        // Check summary accessor
        $this->assertStringContainsString('Updated Order', $updateLog->summary);
        $this->assertStringContainsString('ORD-DIFF-10', $updateLog->record_identifier);

        // Check formatted changes accessor
        $changes = $updateLog->formatted_changes;
        $this->assertCount(2, $changes);
        $fields = array_column($changes, 'field');
        $this->assertContains('customer_name', $fields);
        $this->assertContains('shipping_address', $fields);
    }

    public function test_activity_logs_index_page_renders_with_filters_and_summaries(): void
    {
        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-VIEW-99',
            'customer_name' => 'View Customer',
            'customer_phone' => '9876543210',
            'shipping_address' => 'View Address',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $response = $this->actingAs($this->user)->get(route('activity-logs.index'));

        $response->assertStatus(200);
        $response->assertViewIs('activity-logs.index');
        $response->assertSee('Audit Records');
        $response->assertSee('Log Admin');
        $response->assertSee('ORD-VIEW-99');

        // Test filtering by module
        $filterResponse = $this->actingAs($this->user)->get(route('activity-logs.index', [
            'module' => 'orders',
            'action' => 'create',
        ]));
        $filterResponse->assertStatus(200);
        $filterResponse->assertSee('ORD-VIEW-99');

        // Test searching for order number
        $searchResponse = $this->actingAs($this->user)->get(route('activity-logs.index', [
            'search' => 'ORD-VIEW-99',
        ]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee('ORD-VIEW-99');
    }

    public function test_bulk_order_delete_creates_single_consolidated_activity_log(): void
    {
        $order1 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-01',
            'customer_name' => 'Delete Test 1',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Del Address 1',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $order2 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-02',
            'customer_name' => 'Delete Test 2',
            'customer_phone' => '9876543211',
            'shipping_address' => 'Del Address 2',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        $order3 = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-DEL-03',
            'customer_name' => 'Delete Test 3',
            'customer_phone' => '9876543212',
            'shipping_address' => 'Del Address 3',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        ActivityLog::query()->truncate();

        // Perform bulk deletion via bulkAction route
        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'ids' => [$order1->id, $order2->id, $order3->id],
            'bulk_action' => 'delete',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'bulk-orders-deleted');
        $response->assertSessionHas('bulk_count', 3);

        // Assert all 3 orders deleted
        $this->assertSame(0, Order::query()->whereIn('id', [$order1->id, $order2->id, $order3->id])->count());

        // Assert exactly 1 consolidated log was created
        $deleteLogs = ActivityLog::query()->where('module', 'orders')->where('action', 'delete')->get();
        $this->assertCount(1, $deleteLogs);

        $log = $deleteLogs->first();
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame('success', $log->status);
        $this->assertSame(3, $log->metadata['deleted_count']);
        $this->assertContains('ORD-DEL-01', $log->metadata['order_numbers']);
        $this->assertContains('ORD-DEL-02', $log->metadata['order_numbers']);
        $this->assertContains('ORD-DEL-03', $log->metadata['order_numbers']);
        $this->assertStringContainsString('Deleted 3 orders', $log->summary);
        $this->assertSame('3 Orders', $log->record_identifier);
    }

    public function test_create_activity_log_contains_entity_metadata_and_empty_formatted_changes(): void
    {
        ActivityLog::query()->truncate();

        $project = Project::query()->create([
            'name' => 'Brand New Alpha Project',
            'code' => 'PRJ-ALPHA-100',
            'client_name' => 'Alpha Inc',
            'status' => 'active',
            'amount' => 1200.00,
        ]);

        $log = ActivityLog::query()->where('module', 'projects')->where('action', 'create')->firstOrFail();

        $this->assertSame($project->id, $log->metadata['project_id']);
        $this->assertSame('PRJ-ALPHA-100', $log->metadata['code']);
        $this->assertSame('Brand New Alpha Project', $log->metadata['record_name']);
        $this->assertEmpty($log->formatted_changes);
    }

    public function test_order_shipment_booking_audit_log_captures_shipping_status_courier_and_awb(): void
    {
        ActivityLog::query()->truncate();

        $order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-SHIP-99',
            'customer_name' => 'Shipment Test Customer',
            'customer_phone' => '9876543210',
            'shipping_address' => 'Shipping Street 12',
            'city' => 'Mumbai',
            'pincode' => '400001',
            'order_date' => '2026-09-12',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
        ]);

        ActivityLog::query()->truncate();

        // Update order to booked with courier and AWB - since no name/contact/address/date changed, no order update log is recorded
        $order->update([
            'shipment_status' => 'booked',
            'courier_name' => 'Shree Maruti',
            'awb_number' => '26016784406729',
        ]);

        $this->assertSame(0, ActivityLog::query()->where('module', 'orders')->where('action', 'update')->count());

        // Create log with metadata to test UI rendering
        ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'booking',
            'status' => 'success',
            'metadata' => [
                'order_id' => $order->id,
                'record_name' => $order->order_number,
                'shipment_status' => 'booked',
                'courier_name' => 'Shree Maruti',
                'awb_number' => '26016784406729',
            ],
        ]);

        // Verify index view renders the modal shipping status and courier awb placeholders
        $response = $this->actingAs($this->user)->get(route('activity-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('detail-shipping-status-wrap', false);
        $response->assertSee('detail-courier-awb-wrap', false);
        $response->assertSee('detail-booking-section', false);
        $response->assertSee('Shipping Status');
        $response->assertSee('Courier & AWB', false);

        // Also verify manual_booking action produces empty formatted_changes
        $manualBookingLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'manual_booking',
            'previous_value' => ['status' => 'pending', 'awb_number' => null],
            'new_value' => ['status' => 'processing', 'awb_number' => '123456'],
            'status' => 'success',
            'metadata' => [
                'order_id' => $order->id,
                'courier_name' => 'Blue Dart',
                'awb_number' => '123456',
            ],
        ]);
        $this->assertEmpty($manualBookingLog->formatted_changes);
    }

    public function test_courier_settings_update_logs_only_changed_partner_and_masks_secrets(): void
    {
        $initialPartners = [
            [
                'id' => 'shipmozo-uuid-123',
                'name' => 'Shipmozo',
                'is_active' => true,
                'active_environment' => 'test',
                'production' => [
                    'api_base_url' => 'https://sandbox.shipping-api.com/app/api/v1',
                    'public_key' => 'EG0TR1OkhnZv2mLWtPN6',
                    'private_key' => 'OLD_SECRET_KEY',
                    'warehouse_id' => 'WH-PG-1',
                ],
                'test' => [
                    'api_base_url' => 'https://sandbox.shipping-api.com/app/api/v1',
                    'public_key' => 'TEST_KEY',
                    'private_key' => 'TEST_SECRET',
                    'warehouse_id' => 'WH-PG-TEST',
                ],
                'apis' => [['id' => '1', 'name' => 'Info API', 'endpoint' => '/info']],
            ],
            [
                'id' => 'maruti-uuid-123',
                'name' => 'Shree Maruti',
                'is_active' => false,
                'active_environment' => 'test',
                'production' => ['api_base_url' => 'https://maruti.com'],
                'test' => ['api_base_url' => 'https://test.maruti.com'],
                'apis' => [],
            ],
        ];

        \App\Models\Setting::setValue('courier_partners', json_encode($initialPartners), 'courier');

        ActivityLog::query()->truncate();

        // Update Shipmozo: change active_environment to production and private_key to NEW_SECRET_KEY
        $updatedPartners = $initialPartners;
        $updatedPartners[0]['active_environment'] = 'production';
        $updatedPartners[0]['production']['api_base_url'] = 'https://live.shipping-api.com/app/api/v1';
        $updatedPartners[0]['production']['private_key'] = 'NEW_SECRET_KEY';

        \App\Models\Setting::setValue('courier_partners', json_encode($updatedPartners), 'courier');

        // Only 1 log should be created (for Shipmozo only, not Shree Maruti)
        $logs = ActivityLog::query()->where('module', 'settings')->get();
        $this->assertCount(1, $logs);

        $log = $logs->first();
        $this->assertSame('update', $log->action);
        $this->assertSame('Shipmozo', $log->metadata['courier_name']);
        $this->assertSame('Courier: Shipmozo', $log->record_identifier);
        $this->assertSame('Courier: Shipmozo', $log->metadata['record_name']);

        // Assert summary is human-readable and does NOT dump raw JSON
        $this->assertStringContainsString("Updated Courier Partner 'Shipmozo'", $log->summary);
        $this->assertStringNotContainsString('"apis":', $log->summary);
        $this->assertStringNotContainsString('NEW_SECRET_KEY', $log->summary);
        $this->assertStringNotContainsString('maruti', $log->summary);

        // Assert only changed fields are present in diff
        $this->assertArrayHasKey('active_environment', $log->new_value);
        $this->assertArrayHasKey('production.api_base_url', $log->new_value);
        $this->assertArrayHasKey('production.private_key', $log->new_value);
        $this->assertArrayNotHasKey('is_active', $log->new_value);
        $this->assertArrayNotHasKey('test.api_base_url', $log->new_value);

        // Assert sensitive private_key is masked with [HIDDEN]
        $this->assertSame('[HIDDEN]', $log->previous_value['production.private_key']);
        $this->assertSame('[HIDDEN]', $log->new_value['production.private_key']);
        $this->assertSame('test', $log->previous_value['active_environment']);
        $this->assertSame('production', $log->new_value['active_environment']);
    }

    public function test_courier_settings_single_field_update_generates_concise_summary(): void
    {
        $initialPartners = [
            [
                'id' => 'maruti-uuid-123',
                'name' => 'Shree Maruti',
                'is_active' => false,
                'active_environment' => 'test',
                'production' => ['api_base_url' => 'https://maruti.com'],
                'test' => ['api_base_url' => 'https://test.maruti.com'],
            ],
        ];

        \App\Models\Setting::setValue('courier_partners', json_encode($initialPartners), 'courier');

        ActivityLog::query()->truncate();

        // Toggle Shree Maruti is_active to true
        $updatedPartners = $initialPartners;
        $updatedPartners[0]['is_active'] = true;

        \App\Models\Setting::setValue('courier_partners', json_encode($updatedPartners), 'courier');

        $logs = ActivityLog::query()->where('module', 'settings')->get();
        $this->assertCount(1, $logs);

        $log = $logs->first();
        $this->assertSame("Updated Courier Partner 'Shree Maruti': changed Is Active from 'No' to 'Yes'", $log->summary);
        $this->assertFalse($log->previous_value['is_active']);
        $this->assertTrue($log->new_value['is_active']);
    }

    public function test_log_trimmer_deletes_extra_lines_from_beginning_keeping_max_lines(): void
    {
        $tempLog = tempnam(sys_get_temp_dir(), 'laravel_log_test_');

        // Write 2500 numbered lines
        $lines = [];
        for ($i = 1; $i <= 2500; $i++) {
            $lines[] = "Line {$i}: This is a sample log entry";
        }
        file_put_contents($tempLog, implode("\n", $lines)."\n");

        $this->assertSame(2500, count(file($tempLog, FILE_IGNORE_NEW_LINES)));

        // Trim to 2000 lines
        $result = BoundedLinesStreamHandler::trimFileToMaxLines($tempLog, 2000);
        $this->assertTrue($result);

        $trimmedLines = file($tempLog, FILE_IGNORE_NEW_LINES);
        $this->assertCount(2000, $trimmedLines);

        // First line should be Line 501 (oldest 500 lines deleted from beginning)
        $this->assertSame('Line 501: This is a sample log entry', $trimmedLines[0]);
        // Last line should be Line 2500
        $this->assertSame('Line 2500: This is a sample log entry', $trimmedLines[1999]);

        @unlink($tempLog);
    }

    public function test_logs_trim_artisan_command_executes_successfully(): void
    {
        $this->artisan('logs:trim', ['--lines' => 2000])
            ->assertExitCode(0);
    }

    public function test_activity_logs_older_than_10_days_are_cleaned(): void
    {
        ActivityLog::query()->truncate();

        // 1. Create old log (15 days ago)
        $oldLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'create',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $oldLog->id)->update(['created_at' => now()->subDays(15)]);

        // 2. Create recent log (3 days ago)
        $recentLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'update',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $recentLog->id)->update(['created_at' => now()->subDays(3)]);

        // 3. Create today's log
        $todayLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'booking',
            'status' => 'success',
        ]);

        $this->assertSame(3, ActivityLog::query()->count());

        // Run cleanup
        $deleted = ActivityLogger::cleanOldLogs(10);
        $this->assertSame(1, $deleted);

        // Verify only recent and today's logs remain
        $this->assertDatabaseMissing('activity_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $recentLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $todayLog->id]);
    }

    public function test_activity_logs_clean_artisan_command_works(): void
    {
        ActivityLog::query()->truncate();

        $oldLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'users',
            'action' => 'login',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $oldLog->id)->update(['created_at' => now()->subDays(12)]);

        $this->artisan('activity-logs:clean', ['--days' => 10])
            ->expectsOutput('Cleaned 1 activity log record(s) older than 10 days.')
            ->assertExitCode(0);
    }

    public function test_activity_logs_default_retention_is_60_days_two_months(): void
    {
        ActivityLog::query()->truncate();

        // 70 days old (should be purged)
        $oldLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'create',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $oldLog->id)->update(['created_at' => now()->subDays(70)]);

        // 45 days old (under 2 months, should be retained)
        $retainedLog = ActivityLog::query()->create([
            'user_id' => $this->user->id,
            'module' => 'orders',
            'action' => 'update',
            'status' => 'success',
        ]);
        ActivityLog::query()->where('id', $retainedLog->id)->update(['created_at' => now()->subDays(45)]);

        $deleted = ActivityLogger::cleanOldLogs();
        $this->assertSame(1, $deleted);

        $this->assertDatabaseMissing('activity_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $retainedLog->id]);
    }
}
