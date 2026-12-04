<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class ProjectRepository implements ProjectRepositoryInterface
{
    public function findById(int $id): ?Project
    {
        return Project::query()->find($id);
    }

    public function search(string $term = '', ?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return Project::query()
            ->when($term !== '', static function ($query) use ($term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('code', 'like', '%'.$term.'%')
                        ->orWhere('client_name', 'like', '%'.$term.'%');
                });
            })
            ->when($status !== null && $status !== '', static function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->withCount('orders')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Project
    {
        return Project::query()->create($data);
    }

    public function update(Project $project, array $data): Project
    {
        $project->fill($data);
        $project->save();

        return $project->refresh();
    }

    public function delete(Project $project): bool
    {
        return (bool) $project->delete();
    }

    public function allActive(): Collection
    {
        return Project::query()->orderBy('name')->get();
    }
}
