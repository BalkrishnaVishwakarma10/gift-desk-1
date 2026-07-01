<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Models\Order;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use SplFileObject;
use RuntimeException;

final class OrderService implements OrderServiceInterface
{
    public const PACKAGING_SEQUENCE = ['pending', 'ready_for_packing', 'packed', 'shipped'];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ActivityLogger $activityLogger
    ) {
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->orders->search($filters, $perPage);
    }

    public function create(array $data): Order
    {
        $order = $this->orders->create($data);

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'create',
            newValue: $order->toArray(),
            status: 'success'
        );

        return $order;
    }

    public function update(Order $order, array $data): Order
    {
        $before = $order->toArray();
        $updated = $this->orders->update($order, $data);

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'update',
            previousValue: $before,
            newValue: $updated->toArray(),
            status: 'success'
        );

        return $updated;
    }

    public function delete(Order $order): bool
    {
        $before = $order->toArray();
        $deleted = $this->orders->delete($order);

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'delete',
            previousValue: $before,
            status: $deleted ? 'success' : 'failed'
        );

        return $deleted;
    }

    public function bulkDelete(array $ids): int
    {
        $deleted = $this->orders->bulkDelete($ids);

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'bulk_delete',
            previousValue: ['ids' => $ids],
            newValue: ['deleted' => $deleted],
            status: 'success'
        );

        return $deleted;
    }

    public function importCsv(string $path): Collection
    {
        if (! Storage::disk('local')->exists($path)) {
            throw new RuntimeException('CSV file not found.');
        }

        $file = new SplFileObject(Storage::disk('local')->path($path));
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);

        $headers = [];
        $rows = collect();

        foreach ($file as $index => $row) {
            if ($row === [null] || $row === false) {
                continue;
            }

            if ($index === 0) {
                $headers = array_map(static fn ($header) => strtolower(trim((string) $header)), $row);
                continue;
            }

            $mapped = [];
            foreach ($headers as $headerIndex => $header) {
                $mapped[$header] = $row[$headerIndex] ?? null;
            }

            $rows->push($mapped);
        }

        return $rows;
    }

    public function canGenerateDocuments(Order $order): bool
    {
        return in_array($order->packaging_status, ['packed', 'shipped'], true);
    }
}

