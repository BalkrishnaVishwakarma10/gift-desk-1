<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    private function makeOrder(array $overrides = []): Order
    {
        $project = Project::query()->create([
            'name' => 'Spring Collection',
            'code' => 'SP-001',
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
