<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class OrderPackagingAndDocumentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_advances_shipment_status_in_sequence(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $order = $this->makeOrder();

        $response = $this->actingAs($user)->patch(route('orders.shipment-status.update', $order), [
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

        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => Hash::make('password123'),
        ]);

        $order = $this->makeOrder(['shipment_status' => 'booked']);

        $labelResponse = $this->actingAs($user)->post(route('orders.label', $order));
        $invoiceResponse = $this->actingAs($user)->post(route('orders.invoice', $order));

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

        $this->assertNotEmpty(array_filter($labelFiles, static fn (string $path): bool => str_starts_with($path, 'documents/labels/' . $order->order_number . '-')));
        $this->assertNotEmpty(array_filter($invoiceFiles, static fn (string $path): bool => str_starts_with($path, 'documents/invoices/' . $order->order_number . '-')));
    }

    public function test_opening_label_sheet_keeps_status_as_generated(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user2@example.com',
            'password' => Hash::make('password123'),
        ]);

        $order = $this->makeOrder([
            'shipment_status' => 'booked',
            'printing_status' => 'generated',
        ]);

        // Opening label sheet should NOT prematurely change printing_status to printed
        $response = $this->actingAs($user)->post(route('orders.bulk-label-sheet'), [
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

    public function test_bulk_mark_printed_updates_status_to_printed(): void
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => 'user3@example.com',
            'password' => Hash::make('password123'),
        ]);

        $order1 = $this->makeOrder(['shipment_status' => 'booked', 'printing_status' => 'generated']);
        $order2 = $this->makeOrder(['shipment_status' => 'booked', 'printing_status' => 'generated']);

        $response = $this->actingAs($user)->postJson(route('orders.bulk-mark-printed'), [
            'ids' => [$order1->id, $order2->id],
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'status' => 'printed',
            'updated_count' => 2,
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'printing_status' => 'printed',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order2->id,
            'printing_status' => 'printed',
        ]);

        // Revert test
        $revertResponse = $this->actingAs($user)->postJson(route('orders.bulk-mark-printed'), [
            'ids' => [$order1->id],
            'status' => 'generated',
        ]);
        $revertResponse->assertOk();
        $this->assertDatabaseHas('orders', [
            'id' => $order1->id,
            'printing_status' => 'generated',
        ]);
    }

    public function test_orders_index_renders_shipment_age_properly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 14:00:00'));

        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin_age@example.com',
            'password' => Hash::make('password123'),
        ]);

        $project = Project::query()->create([
            'name' => 'Project Alpha',
            'code' => 'PA-001',
            'client_name' => 'Acme Corp',
            'status' => 'active',
        ]);

        $manifestToday = \App\Models\Manifest::create([
            'project_id'    => $project->id,
            'created_by'    => $user->id,
            'status'        => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-16 10:00:00'),
        ]);

        $manifestYesterday = \App\Models\Manifest::create([
            'project_id'    => $project->id,
            'created_by'    => $user->id,
            'status'        => 'manifested',
            'manifested_at' => Carbon::parse('2026-09-15 10:00:00'),
        ]);

        // 1. Manifested today -> displays "Today"
        $orderToday = $this->makeOrder([
            'project_id'      => $project->id,
            'order_number'    => 'ORD-TODAY',
            'shipment_status' => 'manifested',
            'manifest_id'     => $manifestToday->id,
        ]);

        // 2. Manifested yesterday -> displays "1 Day"
        $orderYesterday = $this->makeOrder([
            'project_id'      => $project->id,
            'order_number'    => 'ORD-YESTERDAY',
            'shipment_status' => 'manifested',
            'manifest_id'     => $manifestYesterday->id,
        ]);

        // 3. Booked order -> displays "—"
        $orderBooked = $this->makeOrder([
            'project_id'      => $project->id,
            'order_number'    => 'ORD-BOOKED',
            'shipment_status' => 'booked',
            'awb_number'      => 'AWB-BOOKED-123',
        ]);

        $response = $this->actingAs($user)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('Today');
        $response->assertSee('1 Day');
        $response->assertSee('Manifested');

        $this->assertSame(0, $orderToday->shipment_age_days);
        $this->assertSame(1, $orderYesterday->shipment_age_days);
        $this->assertNull($orderBooked->shipment_age_days);

        Carbon::setTestNow();
    }

    private function makeOrder(array $overrides = []): Order
    {
        $project = Project::query()->create([
            'name' => 'Spring Collection ' . fake()->unique()->numberBetween(1000, 9999),
            'code' => 'SP-' . fake()->unique()->numberBetween(1000, 999999),
            'client_name' => 'Acme Stores',
            'status' => 'active',
        ]);

        return Order::query()->create(array_merge([
            'project_id' => $project->id,
            'order_number' => 'ORD-' . fake()->unique()->numberBetween(1000, 9999),
            'customer_name' => 'Jane Doe',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'length' => 10.0,
            'width' => 10.0,
            'height' => 10.0,
            'weight' => 0.5,
        ], $overrides));
    }
}
