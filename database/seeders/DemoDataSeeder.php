<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Label;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PackagingStatus;
use App\Models\Project;
use App\Models\ShipmentLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds realistic-looking demo data across every module so the app can be
 * clicked through end-to-end: projects, orders with line items, packaging
 * status history, labels, invoices, shipment logs, extra staff users, and
 * an activity log trail.
 *
 * Run with: php artisan db:seed --class=DemoDataSeeder
 */
final class DemoDataSeeder extends Seeder
{
    private const array PACKAGING_SEQUENCE = ['pending', 'ready_for_packing', 'packed', 'shipped'];

    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@plantsguru.local'],
            [
                'name' => 'System Admin',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        $staff = User::factory()
            ->count(4)
            ->create()
            ->prepend($admin);

        $projects = Project::factory()->count(6)->create();

        $projects->each(function (Project $project) use ($staff): void {
            $orderCount = random_int(4, 9);

            for ($i = 0; $i < $orderCount; $i++) {
                $this->createOrderWithItems($project, $staff->random());
            }
        });

        $this->logActivity($staff, $projects);

        $this->command?->info(sprintf(
            'Demo data seeded: %d users, %d projects, %d orders, %d order items, %d packaging records, %d labels, %d invoices, %d shipment logs.',
            User::query()->count(),
            Project::query()->count(),
            Order::query()->count(),
            OrderItem::query()->count(),
            PackagingStatus::query()->count(),
            Label::query()->count(),
            Invoice::query()->count(),
            ShipmentLog::query()->count(),
        ));
    }

    private function createOrderWithItems(Project $project, User $actor): void
    {
        $packagingStatus = $this->weightedPackagingStatus();
        $orderStatus = in_array($packagingStatus, ['manifested', 'in_transit'], true)
            ? 'completed'
            : ($this->faker()->boolean(90) ? 'confirmed' : 'pending');

        if ($this->faker()->boolean(4)) {
            $orderStatus = 'cancelled';
        }

        /** @var Order $order */
        $order = Order::factory()->create([
            'project_id' => $project->id,
            'status' => $orderStatus,
            'packaging_status' => $packagingStatus,
        ]);

        $items = OrderItem::factory()
            ->count(random_int(1, 4))
            ->create(['order_id' => $order->id]);

        $subtotal = (float) $items->sum('line_total');
        $tax = round($subtotal * 0.05, 2);

        $order->forceFill([
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'grand_total' => round($subtotal + $tax + (float) $order->shipping_cost, 2),
        ])->save();

        if ($packagingStatus !== 'not_booked') {
            PackagingStatus::query()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'status' => $packagingStatus,
                    'updated_by' => $actor->id,
                    'notes' => 'Auto-generated demo packaging update.',
                ]
            );
        }

        if (in_array($packagingStatus, ['booked', 'manifested', 'in_transit'], true)) {
            Label::query()->create([
                'order_id' => $order->id,
                'label_number' => 'LBL-' . strtoupper(Str::random(8)),
                'file_path' => 'demo/labels/' . $order->order_number . '.pdf',
                'format' => 'pdf',
                'generated_at' => now(),
                'generated_by' => $actor->id,
            ]);

            Invoice::query()->create([
                'order_id' => $order->id,
                'invoice_number' => 'INV-' . strtoupper(Str::random(8)),
                'file_path' => 'demo/invoices/' . $order->order_number . '.pdf',
                'format' => 'pdf',
                'generated_at' => now(),
                'generated_by' => $actor->id,
            ]);

            // Create shipment logs
            $tracking = 'TRK' . $this->faker()->numerify('#########');
            ShipmentLog::query()->create([
                'order_id' => $order->id,
                'shipment_status' => 'booked',
                'tracking_number' => $tracking,
                'courier_name' => $order->courier_name,
                'remarks' => 'Shipment booked.',
                'metadata' => ['seeded' => true],
            ]);

            if (in_array($packagingStatus, ['manifested', 'in_transit'], true)) {
                ShipmentLog::query()->create([
                    'order_id' => $order->id,
                    'shipment_status' => $packagingStatus,
                    'tracking_number' => $tracking,
                    'courier_name' => $order->courier_name,
                    'remarks' => 'Shipment transitioned to ' . $packagingStatus,
                    'metadata' => ['seeded' => true],
                ]);
            }
        }
    }

    private function weightedPackagingStatus(): string
    {
        $roll = random_int(1, 100);

        return match (true) {
            $roll <= 40 => 'not_booked',
            $roll <= 70 => 'booked',
            $roll <= 90 => 'manifested',
            default     => 'in_transit',
        };
    }

    private function logActivity($staff, $projects): void
    {
        $modules = ['orders', 'projects', 'packaging', 'documents'];
        $actions = ['created', 'updated', 'status_changed', 'generated'];

        for ($i = 0; $i < 25; $i++) {
            ActivityLog::query()->create([
                'user_id' => $staff->random()->id,
                'module' => $this->faker()->randomElement($modules),
                'action' => $this->faker()->randomElement($actions),
                'previous_value' => null,
                'new_value' => ['note' => 'Demo activity entry #' . ($i + 1)],
                'ip_address' => '127.0.0.1',
                'status' => 'success',
                'metadata' => ['seeded' => true],
            ]);
        }
    }

    private function faker(): \Faker\Generator
    {
        return \Faker\Factory::create();
    }
}
