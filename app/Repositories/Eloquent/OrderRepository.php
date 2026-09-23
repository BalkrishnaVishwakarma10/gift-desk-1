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
        $hasExplicitFilter = ! empty(trim((string) ($filters['search'] ?? '')))
            || ! empty($filters['project_name'])
            || ! empty($filters['printing_status'])
            || ! empty($filters['shipment_status'])
            || ! empty($filters['target_date_filter'])
            || ! empty($filters['dob_filter'])
            || ! empty($filters['occasion'])
            || ! empty($filters['movement_filter']);

        return Order::query()
            ->with(['project', 'labels', 'latestShipmentLog', 'manifest'])
            ->when(! $hasExplicitFilter, function ($query) {
                $query->where(function ($q) {
                    $q->whereNull('shipment_status')
                        ->orWhereIn('shipment_status', ['not_booked', 'draft', 'pending', '']);
                });
            })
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
            ->when($filters['search'] ?? '', function ($query, string $term): void {
                $term = trim($term);
                if ($term === '') {
                    return;
                }
                $query->where(function ($inner) use ($term): void {
                    $inner->where('order_number', 'like', '%'.$term.'%')
                        ->orWhere('customer_name', 'like', '%'.$term.'%')
                        ->orWhere('customer_email', 'like', '%'.$term.'%')
                        ->orWhere('customer_phone', 'like', '%'.$term.'%')
                        ->orWhere('alternate_phone', 'like', '%'.$term.'%')
                        ->orWhere('awb_number', 'like', '%'.$term.'%')
                        ->orWhere('city', 'like', '%'.$term.'%')
                        ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', '%'.$term.'%'));

                    if (is_numeric($term)) {
                        $inner->orWhere('id', (int) $term);
                    }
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
