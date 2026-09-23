<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class OrderLabelDownloadAndPrintTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);
    }

    public function test_bulk_mark_printed_can_set_status_to_downloaded(): void
    {
        $order = $this->makeOrder([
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
        $order = $this->makeOrder([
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
        $order = $this->makeOrder([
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
        $orderNotDownloaded = $this->makeOrder([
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
        $orderDownloaded = $this->makeOrder([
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
        $orderDownloaded = $this->makeOrder([
            'order_number' => 'ORD-DW-1',
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        $orderGenerated = $this->makeOrder([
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
        $order = $this->makeOrder([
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
        $orderUnbooked = $this->makeOrder([
            'order_number' => 'ORD-UB-1',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
        ]);

        $orderBooked = $this->makeOrder([
            'order_number' => 'ORD-BK-2',
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index', ['search' => 'ORD-']));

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
        $orderManifested = $this->makeOrder([
            'order_number' => 'ORD-MNF-1',
            'shipment_status' => 'manifested',
            'printing_status' => 'downloaded',
        ]);

        $orderBooked = $this->makeOrder([
            'order_number' => 'ORD-BK-1',
            'shipment_status' => 'booked',
            'printing_status' => 'downloaded',
        ]);

        // 1. Index page (filtered to downloaded labels)
        $responseIndex = $this->actingAs($this->user)->get(route('orders.index', ['printing_status' => 'downloaded']));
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

    private function makeOrder(array $overrides = []): Order
    {
        $project = Project::query()->firstOrCreate(
            ['code' => 'TEST-PROJ'],
            [
                'name' => 'Test Project',
                'client_name' => 'Test Client',
                'status' => 'active',
            ]
        );

        return Order::query()->create(array_merge([
            'project_id' => $project->id,
            'order_number' => 'ORD-'.fake()->unique()->numberBetween(10000, 99999),
            'customer_name' => 'John Customer',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'printing_status' => 'not_printed',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 0.5,
        ], $overrides));
    }
}
