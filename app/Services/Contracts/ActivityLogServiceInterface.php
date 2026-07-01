<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ActivityLogServiceInterface
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;
}

