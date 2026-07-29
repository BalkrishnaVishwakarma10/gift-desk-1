<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Contracts\Repositories\OrderRepositoryInterface;
use App\Models\Order;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use SplFileObject;
use RuntimeException;

final class OrderService implements OrderServiceInterface
{
    public const SHIPMENT_SEQUENCE = ['not_booked', 'booked', 'manifested', 'in_transit', 'delivered', 'RTO', 'cancelled'];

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
        $itemsData = $data['items'] ?? [];
        unset($data['items']);

        $order = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $itemsData) {
            $order = $this->orders->create($data);
            foreach ($itemsData as $item) {
                $itemAmount = $order->amount > 0 ? $order->amount : ($order->project->amount ?? 0.00);
                if ($itemAmount > 0) {
                    $item['unit_price'] = $itemAmount;
                    $item['line_total'] = $item['quantity'] * $itemAmount;
                }
                $order->items()->create($item);
            }
            return $order;
        });

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'create',
            newValue: $order->load('items')->toArray(),
            status: 'success'
        );

        return $order;
    }

    public function update(Order $order, array $data): Order
    {
        $before = $order->load('items')->toArray();
        $itemsData = $data['items'] ?? [];
        unset($data['items']);

        $updated = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $data, $itemsData) {
            $updated = $this->orders->update($order, $data);
            $updated->items()->delete();
            foreach ($itemsData as $item) {
                $itemAmount = $updated->amount > 0 ? $updated->amount : ($updated->project->amount ?? 0.00);
                if ($itemAmount > 0) {
                    $item['unit_price'] = $itemAmount;
                    $item['line_total'] = $item['quantity'] * $itemAmount;
                }
                $updated->items()->create($item);
            }
            return $updated;
        });

        $this->activityLogger->record(
            module: Module::ORDERS,
            action: 'update',
            previousValue: $before,
            newValue: $updated->load('items')->toArray(),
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
                $headers = array_map(static function ($header): string {
                    $normalized = strtolower(trim((string) $header));

                    return ltrim($normalized, "\xEF\xBB\xBF");
                }, $row);

                $requiredHeaders = ['order_number', 'customer_name', 'length', 'width', 'height', 'weight'];

                foreach ($requiredHeaders as $requiredHeader) {
                    if (! in_array($requiredHeader, $headers, true)) {
                        throw ValidationException::withMessages([
                            'csv_file' => 'The CSV file must contain the "' . $requiredHeader . '" column.',
                        ]);
                    }
                }

                continue;
            }

            $mapped = [];
            foreach ($headers as $headerIndex => $header) {
                $value = isset($row[$headerIndex]) ? trim((string) $row[$headerIndex]) : null;
                $mapped[$header] = $value === '' ? null : $value;
            }

            if (collect($mapped)->filter(static fn ($value) => $value !== null)->isEmpty()) {
                continue;
            }

            $mapped['order_number'] = $mapped['order_number'] ?? null;
            $mapped['customer_name'] = $mapped['customer_name'] ?? null;
            $mapped['length'] = isset($mapped['length']) ? trim((string) $mapped['length']) : null;
            $mapped['width'] = isset($mapped['width']) ? trim((string) $mapped['width']) : null;
            $mapped['height'] = isset($mapped['height']) ? trim((string) $mapped['height']) : null;
            $mapped['weight'] = isset($mapped['weight']) ? trim((string) $mapped['weight']) : null;

            if ($mapped['order_number'] === null || $mapped['customer_name'] === null ||
                $mapped['length'] === null || $mapped['length'] === '' ||
                $mapped['width'] === null || $mapped['width'] === '' ||
                $mapped['height'] === null || $mapped['height'] === '' ||
                $mapped['weight'] === null || $mapped['weight'] === '') {
                throw ValidationException::withMessages([
                    'csv_file' => 'Each CSV row must include order number, customer name, length, width, height, and weight.',
                ]);
            }

            $mapped['order_date'] = $this->normalizeDate($mapped['order_date'] ?? null);
            $mapped['status'] = $this->normalizeOption($mapped['status'] ?? null, ['pending', 'confirmed', 'cancelled', 'completed'], 'pending');
            $mapped['shipment_status'] = 'not_booked';
            $mapped['subtotal'] = 0.00;
            $mapped['shipping_cost'] = 0.00;
            $mapped['tax_amount'] = 0.00;
            $mapped['grand_total'] = 0.00;
            $mapped['courier_name'] = null;
            $mapped['length'] = $this->normalizeDecimal($mapped['length']);
            $mapped['width'] = $this->normalizeDecimal($mapped['width']);
            $mapped['height'] = $this->normalizeDecimal($mapped['height']);
            $mapped['weight'] = $this->normalizeDecimal($mapped['weight']);

            $rows->push($mapped);
        }

        return $rows;
    }

    private function normalizeDate(?string $value): string
    {
        if ($value === null) {
            return now()->toDateString();
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function normalizeOption(?string $value, array $allowed, string $default): string
    {
        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, $allowed, true) ? $normalized : $default;
    }

    private function normalizeDecimal(?string $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        return (float) str_replace(',', '', $value);
    }

    public function canGenerateDocuments(Order $order): bool
    {
        return in_array($order->shipment_status, ['not_booked', 'booked'], true);
    }
}
