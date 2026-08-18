<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProjectRepositoryInterface
{
    public function findById(int $id): ?Project;

    public function search(string $term = '', ?string $status = null, int $perPage = 15): LengthAwarePaginator;

    public function create(array $data): Project;

    public function update(Project $project, array $data): Project;

    public function delete(Project $project): bool;

    public function allActive(): Collection;
}

