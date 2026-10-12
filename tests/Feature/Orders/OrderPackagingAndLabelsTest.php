<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Manifest;
use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class OrderPackagingAndLabelsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createAdminUser(['email' => 'admin@example.com']);
    }

    public function test_bulk_mark_printed_can_set_status_to_downloaded(): void
    {
        $order = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('orders.bulk-mark-printed'), [
            'ids' => [$order->id],
            'status' => 'downloaded',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'printing_status' => 'downloaded',
        ]);
    }

    public function test_bulk_mark_printed_can_set_status_to_printed(): void
    {
        $order = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('orders.bulk-mark-printed'), [
            'ids' => [$order->id],
            'status' => 'printed',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'printing_status' => 'printed',
        ]);
    }

    public function test_bulk_download_labels_action_returns_attachment_and_updates_status(): void
    {
        $order = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'bulk_action' => 'download_labels',
            'ids' => [$order->id],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('text/html', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.html', (string) $response->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'printing_status' => 'downloaded',
        ]);
    }

    public function test_bulk_print_labels_action_blocks_un_downloaded_orders(): void
    {
        $orderNotDownloaded = $this->createOrder([
            'order_number' => 'ORD-ND-101',
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'bulk_action' => 'print_labels',
            'ids' => [$orderNotDownloaded->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Shipping labels must be downloaded before printing. Please download labels first.');
    }

    public function test_bulk_print_labels_action_allows_downloaded_and_printed_orders(): void
    {
        $orderDownloaded = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-action'), [
            'bulk_action' => 'print_labels',
            'ids' => [$orderDownloaded->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'bulk-labels-ready');
        $response->assertSessionHas('label_sheet_mode', 'print_labels');
        $this->assertEquals([$orderDownloaded->id], session('label_sheet_ids'));
    }

    public function test_orders_index_filters_by_downloaded_printing_status(): void
    {
        $orderDownloaded = $this->createOrder([
            'order_number' => 'ORD-DW-1',
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        $orderGenerated = $this->createOrder([
            'order_number' => 'ORD-GN-2',
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index', [
            'printing_status' => 'downloaded',
        ]));

        $response->assertOk();
        $response->assertSee('ORD-DW-1');
        $response->assertDontSee('ORD-GN-2');
    }

    public function test_bulk_label_sheet_route_renders_correctly_with_mode(): void
    {
        $order = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $responseDownload = $this->actingAs($this->user)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'download_labels',
        ]);

        $responseDownload->assertOk();
        $this->assertStringContainsString('text/html', (string) $responseDownload->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $responseDownload->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.html', (string) $responseDownload->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'printing_status' => 'downloaded',
        ]);

        $responsePrint = $this->actingAs($this->user)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'print_labels',
        ]);

        $responsePrint->assertOk();
        $responsePrint->assertViewHas('mode', 'print_labels');
    }

    public function test_orders_index_renders_bulk_action_bar_with_control_buttons(): void
    {
        $this->createOrder([
            'order_number' => 'ORD-UB-1',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
        ]);

        $this->createOrder([
            'order_number' => 'ORD-BK-2',
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('id="bulk-create-shipment-btn"', false);
        $response->assertSee('id="bulk-generate-btn"', false);
        $response->assertSee('id="bulk-download-btn"', false);
        $response->assertSee('id="bulk-print-btn"', false);
        $response->assertSee('data-printing-status="not_printed"', false);
        $response->assertSee('data-printing-status="generated"', false);
        $response->assertSee('data-shipment-status="not_booked"', false);
        $response->assertSee('data-shipment-status="booked"', false);
    }

    public function test_manifested_order_hides_download_and_print_label_buttons_on_index_and_show(): void
    {
        $orderManifested = $this->createOrder([
            'order_number' => 'ORD-MNF-1',
            'shipment_status' => 'manifested',
            'printing_status' => 'downloaded',
        ]);

        $orderBooked = $this->createOrder([
            'order_number' => 'ORD-BK-1',
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        // 1. Index page
        $responseIndex = $this->actingAs($this->user)->get(route('orders.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee("confirmDownloadLabels([{$orderBooked->id}])", false);
        $responseIndex->assertDontSee("confirmDownloadLabels([{$orderManifested->id}])", false);

        // 2. Show page for manifested order
        $responseShowManifested = $this->actingAs($this->user)->get(route('orders.show', $orderManifested));
        $responseShowManifested->assertOk();
        $responseShowManifested->assertDontSee('id="btn-download-label"', false);
        $responseShowManifested->assertDontSee('id="btn-print-label"', false);

        // 3. Show page for booked order
        $responseShowBooked = $this->actingAs($this->user)->get(route('orders.show', $orderBooked));
        $responseShowBooked->assertOk();
        $responseShowBooked->assertSee('id="btn-download-label"', false);
        $responseShowBooked->assertSee('id="btn-print-label"', false);
    }

    public function test_it_advances_shipment_status_in_sequence(): void
    {
        $order = $this->createOrder();

        $response = $this->actingAs($this->user)->patch(route('orders.shipment-status.update', $order), [
            'status' => 'booked',
            'notes' => 'Booking shipment',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'shipment_status' => 'booked',
        ]);

        $this->assertDatabaseHas('shipment_status', [
            'order_id' => $order->id,
            'status' => 'booked',
            'notes' => 'Booking shipment',
        ]);
    }

    public function test_it_generates_label_and_invoice_after_packing(): void
    {
        Storage::fake('local');

        $order = $this->createOrder(['shipment_status' => 'booked']);

        $labelResponse = $this->actingAs($this->user)->post(route('orders.label', $order));
        $invoiceResponse = $this->actingAs($this->user)->post(route('orders.invoice', $order));

        $labelResponse->assertRedirect();
        $invoiceResponse->assertRedirect();

        $this->assertDatabaseHas('labels', [
            'order_id' => $order->id,
            'format' => 'pdf',
        ]);

        $this->assertDatabaseHas('invoices', [
            'order_id' => $order->id,
            'format' => 'pdf',
        ]);

        $labelFiles = Storage::disk('local')->allFiles('documents/labels');
        $invoiceFiles = Storage::disk('local')->allFiles('documents/invoices');

        $this->assertNotEmpty(array_filter($labelFiles, static fn (string $path): bool => str_starts_with($path, 'documents/labels/'.$order->order_number.'-')));
        $this->assertNotEmpty(array_filter($invoiceFiles, static fn (string $path): bool => str_starts_with($path, 'documents/invoices/'.$order->order_number.'-')));
    }

    public function test_opening_label_sheet_keeps_status_as_generated(): void
    {
        $order = $this->createOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->post(route('orders.bulk-label-sheet'), [
            'ids' => [$order->id],
            'mode' => 'print_labels',
        ]);

        $response->assertOk();
        $response->assertViewIs('labels.sheet');
        $response->assertSee('Print All Labels');
        $response->assertSee('Mark as Printed');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'printing_status' => 'generated',
        ]);
    }

    public function test_orders_index_renders_shipment_age_properly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $project = $this->createProject([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Acme Corp',
            'status' => 'active',
        ]);

        $manifestToday = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-16 10:00:00'),
        ]);

        $manifestYesterday = Manifest::create([
            'project_id' => $project->id,
            'created_by' => $this->user->id,
            'status' => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-15 10:00:00'),
        ]);

        // 1. Manifested today -> displays "Today"
        $orderToday = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-TODAY',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifestToday->id,
        ]);

        // 2. Manifested yesterday -> displays "1 Day"
        $orderYesterday = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-YESTERDAY',
            'shipment_status' => 'manifested',
            'manifest_id' => $manifestYesterday->id,
        ]);

        // 3. Booked order -> displays "—"
        $orderBooked = $this->createOrder([
            'project_id' => $project->id,
            'order_number' => 'ORD-BOOKED',
            'shipment_status' => 'booked',
            'awb_number' => 'AWB-BOOKED-123',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('Today');
        $response->assertSee('1 Day');
        $response->assertSee('Manifested');

        $this->assertSame(0, $orderToday->shipment_age_days);
        $this->assertSame(1, $orderYesterday->shipment_age_days);
        $this->assertNull($orderBooked->shipment_age_days);

        Carbon::setTestNow();
    }
}
