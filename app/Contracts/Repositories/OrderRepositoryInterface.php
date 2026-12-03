<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface OrderRepositoryInterface
{
    public function findById(int $id): ?Order;

    public function buildFilteredQuery(array $filters = []): Builder;

    public function search(array $filters = [], int $perPage = 100): LengthAwarePaginator;

    public function create(array $data): Order;

    public function update(Order $order, array $data): Order;

    public function delete(Order $order): bool;

    public function bulkDelete(array $ids): int;

    public function all(): Collection;
}
