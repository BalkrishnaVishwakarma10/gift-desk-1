<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class OrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): ?Order
    {
        return Order::query()->with(['project', 'items'])->find($id);
    }

    public function search(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        return Order::query()
            ->with(['project', 'labels', 'latestShipmentLog', 'manifest'])
            ->when($filters['project_name'] ?? null, fn ($query, $name) => $query->whereHas(
                'project', fn ($q) => $q->where('name', 'like', '%' . $name . '%')
            ))
            ->when($filters['printing_status'] ?? null, function ($query, $status) {
                $query->where('printing_status', $status);
            })
            ->when($filters['shipment_status'] ?? null, function ($query, $status) {
                if ($status === 'no_movement' || $status === 'stuck') {
                    $query->where('is_stuck', true)
                        ->whereNotIn('shipment_status', ['delivered', 'cancelled', 'rto', 'RTO']);
                } else {
                    $query->where('shipment_status', $status);
                }
            })
            ->when($filters['movement_filter'] ?? null, function ($query, $movementFilter) {
                if ($movementFilter === 'no_movement' || $movementFilter === 'stuck') {
                    $query->where('is_stuck', true)
                        ->whereNotIn('shipment_status', ['delivered', 'cancelled', 'rto', 'RTO']);
                } elseif ($movementFilter === 'normal') {
                    $query->where('is_stuck', false);
                }
            })
            ->when($filters['dob_filter'] ?? null, function ($query, $dobFilter) {
                if ($dobFilter === 'due_soon') {
                    $query->dueForBirthdayShipping(6);
                } elseif ($dobFilter === 'overdue') {
                    $query->whereNotNull('dob')
                        ->whereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO'])
                        ->whereDate('dob', '<', now()->addDays(6)->toDateString());
                } elseif ($dobFilter === 'due_today') {
                    $query->whereNotNull('dob')
                        ->whereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO'])
                        ->whereDate('dob', '=', now()->addDays(6)->toDateString());
                } elseif ($dobFilter === 'upcoming') {
                    $query->whereNotNull('dob')
                        ->whereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO'])
                        ->whereDate('dob', '>', now()->addDays(6)->toDateString())
                        ->whereDate('dob', '<=', now()->addDays(12)->toDateString());
                } elseif ($dobFilter === 'all_dob') {
                    $query->whereNotNull('dob');
                }
            })
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('order_number', 'like', '%' . $term . '%')
                        ->orWhere('customer_name', 'like', '%' . $term . '%')
                        ->orWhere('customer_email', 'like', '%' . $term . '%');
                });
            })
            ->latest('order_date')
            ->paginate($perPage);
    }

    public function create(array $data): Order
    {
        return Order::query()->create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->fill($data);
        $order->save();

        return $order->refresh();
    }

    public function delete(Order $order): bool
    {
        return (bool) $order->forceDelete();
    }

    public function bulkDelete(array $ids): int
    {
        return Order::withTrashed()->whereIn('id', $ids)->forceDelete();
    }

    public function all(): Collection
    {
        return Order::query()->with(['project', 'labels', 'latestShipmentLog'])->latest()->get();
    }
}

