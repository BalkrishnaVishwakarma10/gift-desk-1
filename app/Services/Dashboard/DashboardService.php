<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Order;
use App\Models\Project;
use App\Services\Contracts\DashboardServiceInterface;
use Illuminate\Support\Facades\DB;

final class DashboardService implements DashboardServiceInterface
{
    public function summary(): array
    {
        $orderStats = Order::query()
            ->selectRaw("
                COUNT(*) as total_orders,
                SUM(CASE WHEN shipment_status = 'ready_for_packing' THEN 1 ELSE 0 END) as ready_for_packing,
                SUM(CASE WHEN shipment_status = 'packed' THEN 1 ELSE 0 END) as packed_orders,
                SUM(CASE WHEN shipment_status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN shipment_status = 'pending' THEN 1 ELSE 0 END) as pending_orders
            ")
            ->first();

        return [
            'total_projects' => Project::query()->count(),
            'total_orders' => (int) ($orderStats->total_orders ?? 0),
            'ready_for_packing' => (int) ($orderStats->ready_for_packing ?? 0),
            'packed_orders' => (int) ($orderStats->packed_orders ?? 0),
            'shipped_orders' => (int) ($orderStats->shipped_orders ?? 0),
            'pending_orders' => (int) ($orderStats->pending_orders ?? 0),
        ];
    }

    public function ordersByProject(): array
    {
        return Project::query()
            ->withCount('orders')
            ->orderBy('name')
            ->get()
            ->map(fn ($project) => ['label' => $project->name, 'value' => $project->orders_count])
            ->all();
    }

    public function shipmentStatus(): array
    {
        return Order::query()
            ->select('shipment_status', DB::raw('count(*) as total'))
            ->groupBy('shipment_status')
            ->orderBy('shipment_status')
            ->get()
            ->map(function ($row) {
                $status = (string) $row->shipment_status;
                $formattedLabel = match (strtolower($status)) {
                    'not_booked'        => 'Not Booked',
                    'ready_for_packing' => 'Ready for Packing',
                    'booked'            => 'Booked',
                    'packed'            => 'Packed',
                    'manifest_pending'  => 'Manifest Pending',
                    'manifested'        => 'Manifested',
                    'in_transit'        => 'In Transit',
                    'shipped'           => 'Shipped',
                    'delivered'         => 'Delivered',
                    'rto'               => 'RTO',
                    'cancelled'         => 'Cancelled',
                    default             => ucwords(str_replace('_', ' ', $status)),
                };

                return [
                    'label' => $formattedLabel,
                    'value' => (int) $row->total,
                ];
            })
            ->all();
    }

    public function dailyOrders(): array
    {
        return Order::query()
            ->where('order_date', '>=', now()->subDays(60)->toDateString())
            ->selectRaw('DATE(order_date) as label, count(*) as value')
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value])
            ->all();
    }

    public function dailyShipments(): array
    {
        return Order::query()
            ->where('shipment_status', 'shipped')
            ->where('updated_at', '>=', now()->subDays(60))
            ->selectRaw('DATE(updated_at) as label, count(*) as value')
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value])
            ->all();
    }
}

