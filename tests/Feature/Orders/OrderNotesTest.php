<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderNotesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Project $project;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser(['name' => 'Support Manager', 'email' => 'support@example.com']);

        $this->project = $this->createProject([
            'name' => 'Corporate Gifting',
            'code' => 'CG-101',
            'client_name' => 'Acme Inc',
            'amount' => 500.00,
        ]);

        $this->order = Order::query()->create([
            'project_id' => $this->project->id,
            'order_number' => 'ORD-NOTE-001',
            'customer_name' => 'Alice Walker',
            'order_date' => '2026-10-13',
            'status' => 'pending',
            'shipment_status' => 'not_booked',
            'amount' => 500.00,
        ]);
    }

    public function test_orders_index_renders_note_button_for_each_order(): void
    {
        // Add 1 note to the order
        $this->order->orderNotes()->create([
            'user_id' => $this->user->id,
            'note' => 'Customer requested delivery before 5 PM.',
        ]);

        $response = $this->actingAs($this->user)->get(route('orders.index'));

        $response->assertOk();
        $response->assertSee('order-note-btn-' . $this->order->id);
        $response->assertSee('modal-order-notes');
        $response->assertSee('1 note');
    }

    public function test_can_fetch_order_notes_via_api(): void
    {
        $note1 = $this->order->orderNotes()->create([
            'user_id' => $this->user->id,
            'note' => 'First note: Awaiting warehouse check.',
        ]);

        $note2 = $this->order->orderNotes()->create([
            'user_id' => $this->user->id,
            'note' => 'Second note: Checked and ready to ship.',
        ]);

        $response = $this->actingAs($this->user)->getJson(route('orders.notes.index', $this->order));

        $response->assertOk();
        $response->assertJson([
            'order_id' => $this->order->id,
            'order_number' => 'ORD-NOTE-001',
            'notes_count' => 2,
        ]);

        $response->assertJsonFragment([
            'note' => 'First note: Awaiting warehouse check.',
            'user_name' => 'Support Manager',
        ]);
        $response->assertJsonFragment([
            'note' => 'Second note: Checked and ready to ship.',
            'user_name' => 'Support Manager',
        ]);
    }

    public function test_can_create_order_note_and_persists_in_database(): void
    {
        $payload = [
            'note' => 'Courier dispatched offline via Bluedart tracking 987654321.',
        ];

        $response = $this->actingAs($this->user)->postJson(route('orders.notes.store', $this->order), $payload);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'notes_count' => 1,
            'note' => [
                'note' => 'Courier dispatched offline via Bluedart tracking 987654321.',
                'user_name' => 'Support Manager',
            ],
        ]);

        $this->assertDatabaseHas('order_notes', [
            'order_id' => $this->order->id,
            'user_id' => $this->user->id,
            'note' => 'Courier dispatched offline via Bluedart tracking 987654321.',
        ]);
    }

    public function test_order_note_validation_fails_on_empty_content(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('orders.notes.store', $this->order), [
            'note' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['note']);
    }

    public function test_order_notes_cascade_deleted_when_order_is_deleted(): void
    {
        $note = $this->order->orderNotes()->create([
            'user_id' => $this->user->id,
            'note' => 'Note to be deleted with order.',
        ]);

        $this->order->delete(); // soft delete

        // Hard delete to test foreign key cascade
        $this->order->forceDelete();

        $this->assertDatabaseMissing('order_notes', [
            'id' => $note->id,
        ]);
    }
}
