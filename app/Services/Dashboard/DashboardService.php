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

    public function birthdayAlerts(int $leadDays = 6): array
    {
        $today = now()->startOfDay();
        $targetAlertDate = $today->copy()->addDays($leadDays + 6);

        $orders = Order::query()
            ->with(['project'])
            ->whereNotNull('dob')
            ->where(function ($q) {
                $q->whereNull('shipment_status')
                  ->orWhereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO']);
            })
            ->whereDate('dob', '<=', $targetAlertDate->toDateString())
            ->orderBy('dob', 'asc')
            ->get();

        $overdueOrders = [];
        $dueTodayOrders = [];
        $upcomingOrders = [];

        foreach ($orders as $order) {
            $dob = $order->dob ? $order->dob->copy()->startOfDay() : null;
            if (!$dob) {
                continue;
            }
            $shipByDate = $order->ship_by_date ? $order->ship_by_date->copy()->startOfDay() : null;

            $itemData = [
                'id'                => $order->id,
                'order_number'      => $order->order_number,
                'customer_name'     => $order->customer_name,
                'customer_phone'    => $order->customer_phone,
                'project_name'      => $order->project?->name ?? '—',
                'dob'               => $dob->format('Y-m-d'),
                'dob_formatted'     => $dob->format('d M Y'),
                'ship_by_date'      => $shipByDate ? $shipByDate->format('Y-m-d') : '',
                'ship_by_formatted' => $shipByDate ? $shipByDate->format('d M Y') : '',
                'days_until_dob'    => (int) $today->diffInDays($dob, false),
                'status'            => $order->status,
                'shipment_status'  => $order->shipment_status ?: 'not_booked',
                'city'              => $order->extracted_city,
                'pincode'           => $order->extracted_pincode,
                'dispatch_status'   => 'normal',
            ];

            if ($dob->isPast() && !$dob->isToday()) {
                $itemData['dispatch_status'] = 'overdue';
                $overdueOrders[] = $itemData;
            } elseif ($shipByDate && $shipByDate->isPast() && !$shipByDate->isToday()) {
                $itemData['dispatch_status'] = 'overdue';
                $overdueOrders[] = $itemData;
            } elseif (($shipByDate && $shipByDate->isToday()) || ($dob->diffInDays($today, false) >= 0 && $dob->diffInDays($today, false) <= $leadDays)) {
                $itemData['dispatch_status'] = 'due_today';
                $dueTodayOrders[] = $itemData;
            } else {
                $itemData['dispatch_status'] = 'upcoming';
                $upcomingOrders[] = $itemData;
            }
        }

        return [
            'total_due_count'  => count($overdueOrders) + count($dueTodayOrders),
            'overdue_count'    => count($overdueOrders),
            'due_today_count'  => count($dueTodayOrders),
            'upcoming_count'   => count($upcomingOrders),
            'total_actionable' => count($orders),
            'overdue_orders'   => $overdueOrders,
            'due_today_orders' => $dueTodayOrders,
            'upcoming_orders'  => $upcomingOrders,
            'all_orders'       => array_merge($overdueOrders, $dueTodayOrders, $upcomingOrders),
        ];
    }
}

