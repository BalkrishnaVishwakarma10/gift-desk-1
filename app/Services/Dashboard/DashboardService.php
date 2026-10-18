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
                SUM(CASE WHEN shipment_status IN ('not_booked', 'ready_for_packing', 'pending', 'booked', 'manifest_pending') OR shipment_status IS NULL OR shipment_status = '' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN shipment_status IN ('manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'shipped', 'rto') THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN shipment_status = 'ready_for_packing' THEN 1 ELSE 0 END) as ready_for_packing,
                SUM(CASE WHEN shipment_status = 'packed' THEN 1 ELSE 0 END) as packed_orders,
                SUM(CASE WHEN shipment_status IN ('booked', 'manifest_pending') THEN 1 ELSE 0 END) as manifest_queue_count,
                SUM(CASE WHEN shipment_status IN ('not_booked', 'ready_for_packing', 'pending') OR shipment_status IS NULL OR shipment_status = '' THEN 1 ELSE 0 END) as unbooked_count,
                SUM(CASE WHEN LOWER(shipment_status) = 'ndr' THEN 1 ELSE 0 END) as ndr_count,
                SUM(CASE WHEN is_stuck = 1 AND LOWER(shipment_status) IN ('in_transit', 'ofd', 'ndr', 'shipped') THEN 1 ELSE 0 END) as stuck_count
            ")
            ->first();

        $todayStr = now()->toDateString();
        $dispatchedToday = (int) Order::query()
            ->leftJoin('manifests', 'manifests.id', '=', 'orders.manifest_id')
            ->whereIn('orders.shipment_status', ['manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'shipped', 'rto'])
            ->whereRaw('DATE(COALESCE(orders.shipped_at, manifests.manifested_at, manifests.created_at, orders.updated_at)) = ?', [$todayStr])
            ->count();

        return [
            'total_projects' => Project::query()->count(),
            'total_orders' => (int) ($orderStats->total_orders ?? 0),
            'ready_for_packing' => (int) ($orderStats->ready_for_packing ?? 0),
            'packed_orders' => (int) ($orderStats->packed_orders ?? 0),
            'shipped_orders' => (int) ($orderStats->shipped_orders ?? 0),
            'pending_orders' => (int) ($orderStats->pending_orders ?? 0),
            'manifest_queue_count' => (int) ($orderStats->manifest_queue_count ?? 0),
            'unbooked_count' => (int) ($orderStats->unbooked_count ?? 0),
            'ndr_count' => (int) ($orderStats->ndr_count ?? 0),
            'stuck_count' => (int) ($orderStats->stuck_count ?? 0),
            'dispatched_today' => $dispatchedToday,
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
                    'not_booked' => 'Not Booked',
                    'ready_for_packing' => 'Ready for Packing',
                    'booked' => 'Booked',
                    'packed' => 'Packed',
                    'manifest_pending' => 'Manifest Pending',
                    'manifested' => 'Manifested',
                    'in_transit' => 'In Transit',
                    'ofd' => 'Out for Delivery',
                    'ndr' => 'NDR (Non-Delivery Report)',
                    'shipped' => 'Shipped',
                    'delivered' => 'Delivered',
                    'rto' => 'RTO',
                    'cancelled' => 'Cancelled',
                    default => ucwords(str_replace('_', ' ', $status)),
                };

                return [
                    'key' => $status ?: 'not_booked',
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
            ->leftJoin('manifests', 'manifests.id', '=', 'orders.manifest_id')
            ->whereIn('orders.shipment_status', ['manifested', 'in_transit', 'ofd', 'ndr', 'delivered', 'shipped', 'rto'])
            ->whereRaw('COALESCE(orders.shipped_at, manifests.manifested_at, manifests.created_at, orders.updated_at) >= ?', [now()->subDays(60)->toDateTimeString()])
            ->selectRaw('DATE(COALESCE(orders.shipped_at, manifests.manifested_at, manifests.created_at, orders.updated_at)) as label, count(*) as value')
            ->groupBy('label')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->label, 'value' => (int) $row->value])
            ->all();
    }

    public function birthdayAlerts(int $leadDays = 6): array
    {
        $today = now()->startOfDay();
        $targetAlertDate = $today->copy()->addDays($leadDays + 6);

        $orders = Order::query()
            ->with(['project'])
            ->whereNotNull('target_date')
            ->where(function ($q) {
                $q->whereNull('shipment_status')
                    ->orWhere('shipment_status', '')
                    ->orWhereIn('shipment_status', ['not_booked']);
            })
            ->whereDate('target_date', '<=', $targetAlertDate->toDateString())
            ->orderBy('target_date', 'asc')
            ->get();

        $overdueOrders = [];
        $dueTodayOrders = [];
        $upcomingOrders = [];

        foreach ($orders as $order) {
            $targetDate = $order->effective_target_date ? $order->effective_target_date->copy()->startOfDay() : null;
            if (! $targetDate) {
                continue;
            }
            $shipByDate = $order->ship_by_date ? $order->ship_by_date->copy()->startOfDay() : null;
            $occasion = $order->occasion_context;

            $itemData = [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'project_name' => $order->project?->name ?? '—',
                'target_date' => $targetDate->format('Y-m-d'),
                'target_date_formatted' => $targetDate->format('d M Y'),
                'dob' => $targetDate->format('Y-m-d'),
                'dob_formatted' => $targetDate->format('d M Y'),
                'ship_by_date' => $shipByDate ? $shipByDate->format('Y-m-d') : '',
                'ship_by_formatted' => $shipByDate ? $shipByDate->format('d M Y') : '',
                'days_until_target_date' => (int) $today->diffInDays($targetDate, false),
                'days_until_dob' => (int) $today->diffInDays($targetDate, false),
                'occasion' => $order->project?->occasion ?: null,
                'occasion_context' => $occasion,
                'status' => $order->status,
                'shipment_status' => $order->shipment_status ?: 'not_booked',
                'city' => $order->extracted_city,
                'pincode' => $order->extracted_pincode,
                'dispatch_status' => 'normal',
            ];

            if ($targetDate->isPast() && ! $targetDate->isToday()) {
                $itemData['dispatch_status'] = 'overdue';
                $overdueOrders[] = $itemData;
            } elseif ($shipByDate && $shipByDate->isPast() && ! $shipByDate->isToday()) {
                $itemData['dispatch_status'] = 'overdue';
                $overdueOrders[] = $itemData;
            } elseif (($shipByDate && $shipByDate->isToday()) || ($targetDate->diffInDays($today, false) >= 0 && $targetDate->diffInDays($today, false) <= $leadDays)) {
                $itemData['dispatch_status'] = 'due_today';
                $dueTodayOrders[] = $itemData;
            } else {
                $itemData['dispatch_status'] = 'upcoming';
                $upcomingOrders[] = $itemData;
            }
        }

        return [
            'total_due_count' => count($overdueOrders) + count($dueTodayOrders),
            'overdue_count' => count($overdueOrders),
            'due_today_count' => count($dueTodayOrders),
            'upcoming_count' => count($upcomingOrders),
            'total_actionable' => count($orders),
            'overdue_orders' => $overdueOrders,
            'due_today_orders' => $dueTodayOrders,
            'upcoming_orders' => $upcomingOrders,
            'all_orders' => array_merge($overdueOrders, $dueTodayOrders, $upcomingOrders),
        ];
    }
}
