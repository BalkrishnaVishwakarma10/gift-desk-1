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

    public function search(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['project', 'labels'])
            ->when($filters['project_name'] ?? null, fn ($query, $name) => $query->whereHas(
                'project', fn ($q) => $q->where('name', 'like', '%' . $name . '%')
            ))
            ->when($filters['printing_status'] ?? null, function ($query, $status) {
                if ($status === 'printed') {
                    $query->whereHas('labels');
                } elseif ($status === 'not_printed') {
                    $query->whereDoesntHave('labels');
                }
            })
            ->when($filters['shipment_status'] ?? null, fn ($query, $status) => $query->where('packaging_status', $status))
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
        return (bool) $order->delete();
    }

    public function bulkDelete(array $ids): int
    {
        return Order::query()->whereIn('id', $ids)->delete();
    }

    public function all(): Collection
    {
        return Order::query()->with(['project', 'labels'])->latest()->get();
    }
}

