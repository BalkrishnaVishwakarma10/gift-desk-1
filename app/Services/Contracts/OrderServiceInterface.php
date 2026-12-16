<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface OrderServiceInterface
{
    public function paginate(array $filters = [], int $perPage = 100): LengthAwarePaginator;

    public function filteredQuery(array $filters = []): Builder;

    public function deliveredPlantsCount(array $filters = []): int;

    public function create(array $data): Order;

    public function update(Order $order, array $data): Order;

    public function delete(Order $order): bool;

    public function bulkDelete(array $ids): int;

    public function importCsv(string $path): Collection;

    public function generateErrorCsv(string $originalPath, array $rowErrors, string $errorFileName): string;

    public function generateErrorSpreadsheet(string $originalPath, array $rowErrors, string $errorFileName): string;

    public function canGenerateDocuments(Order $order): bool;
}
