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
        return [
            'total_projects' => Project::query()->count(),
            'total_orders' => Order::query()->count(),
            'ready_for_packing' => Order::query()->where('packaging_status', 'ready_for_packing')->count(),
            'packed_orders' => Order::query()->where('packaging_status', 'packed')->count(),
            'shipped_orders' => Order::query()->where('packaging_status', 'shipped')->count(),
            'pending_orders' => Order::query()->where('packaging_status', 'pending')->count(),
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
            ->select('packaging_status', DB::raw('count(*) as total'))
            ->groupBy('packaging_status')
            ->orderBy('packaging_status')
            ->get()
            ->map(fn ($row) => ['label' => $row->packaging_status, 'value' => (int) $row->total])
            ->all();
    }

    public function dailyOrders(): array
    {
        return Order::query()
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
            ->where('packaging_status', 'shipped')
            ->selectRaw('DATE(updated_at) as label, count(*) as value')
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value])
            ->all();
    }
}

