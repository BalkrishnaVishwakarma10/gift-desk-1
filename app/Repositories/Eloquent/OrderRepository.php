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
            ->when($filters['project_id'] ?? null, fn ($query, $pId) => $query->where('project_id', $pId))
            ->when($filters['project_name'] ?? null, fn ($query, $name) => $query->whereHas(
                'project', fn ($q) => $q->where('name', 'like', '%'.$name.'%')
            ))
            ->when($filters['printing_status'] ?? null, function ($query, $status) {
                $query->where('printing_status', $status);
            })
            ->when($filters['shipment_status'] ?? null, function ($query, $status) {
                if ($status === 'no_movement' || $status === 'stuck') {
                    $query->where('is_stuck', true)
                        ->whereNotIn('shipment_status', ['delivered', 'cancelled', 'rto', 'RTO']);
                } elseif (in_array(strtolower($status), ['ofd', 'ndr', 'rto'], true)) {
                    $query->whereIn('shipment_status', [strtolower($status), strtoupper($status)]);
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
            ->when($filters['target_date_filter'] ?? $filters['dob_filter'] ?? null, function ($query, $filter) {
                if ($filter === 'due_soon') {
                    $query->dueForTargetDateShipping(6);
                } elseif ($filter === 'overdue') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO']);
                        })
                        ->whereDate('target_date', '<', now()->addDays(6)->toDateString());
                } elseif ($filter === 'due_today') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO']);
                        })
                        ->whereDate('target_date', '=', now()->addDays(6)->toDateString());
                } elseif ($filter === 'upcoming') {
                    $query->whereNotNull('target_date')
                        ->where(function ($q) {
                            $q->whereNull('shipment_status')
                                ->orWhereNotIn('shipment_status', ['shipped', 'delivered', 'cancelled', 'rto', 'RTO']);
                        })
                        ->whereDate('target_date', '>', now()->addDays(6)->toDateString())
                        ->whereDate('target_date', '<=', now()->addDays(12)->toDateString());
                } elseif (in_array($filter, ['all_target_dates', 'all_dob'], true)) {
                    $query->whereNotNull('target_date');
                }
            })
            ->when($filters['occasion'] ?? null, function ($query, $occasion) {
                $query->whereHas('project', function ($q) use ($occasion) {
                    $q->where('occasion', 'like', '%'.$occasion.'%');
                });
            })
            ->when($filters['zones'] ?? $filters['zone'] ?? null, function ($query, $zones) {
                $zoneList = is_array($zones) ? $zones : [$zones];
                $cleaned = array_values(array_filter(array_map('trim', $zoneList), fn ($z) => $z !== ''));
                if (empty($cleaned)) {
                    return;
                }

                $query->where(function ($q) use ($cleaned) {
                    $q->whereIn('zone', $cleaned);

                    foreach ($cleaned as $z) {
                        $pincodePrefixes = Order::getPincodePrefixesForZone($z);
                        if (! empty($pincodePrefixes)) {
                            $q->orWhere(function ($sub) use ($pincodePrefixes) {
                                $sub->where(function ($nullCheck) {
                                    $nullCheck->whereNull('zone')->orWhere('zone', '');
                                });
                                $sub->where(function ($pinCheck) use ($pincodePrefixes) {
                                    foreach ($pincodePrefixes as $prefix) {
                                        $pinCheck->orWhere('pincode', 'like', $prefix.'%');
                                    }
                                });
                            });
                        }
                    }
                });
            })
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('order_number', 'like', '%'.$term.'%')
                        ->orWhere('customer_name', 'like', '%'.$term.'%')
                        ->orWhere('customer_email', 'like', '%'.$term.'%');
                });
            })
            ->latest('order_date')
            ->paginate($perPage)
            ->withQueryString();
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
