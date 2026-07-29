<?php

declare(strict_types=1);

namespace App\Services\Project;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Project;
use App\Services\Contracts\ProjectServiceInterface;
use App\Services\Logging\ActivityLogger;
use App\Support\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ProjectService implements ProjectServiceInterface
{
    public function __construct(
        private readonly ProjectRepositoryInterface $projects,
        private readonly ActivityLogger $activityLogger
    ) {
    }

    public function paginate(string $term = '', ?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->projects->search($term, $status, $perPage);
    }

    public function create(array $data): Project
    {
        if (empty($data['code'])) {
            $data['code'] = 'PRJ-' . strtoupper(\Illuminate\Support\Str::random(8));
            while (Project::query()->where('code', $data['code'])->exists()) {
                $data['code'] = 'PRJ-' . strtoupper(\Illuminate\Support\Str::random(8));
            }
        }

        $project = $this->projects->create($data);

        $this->activityLogger->record(
            module: Module::PROJECTS,
            action: 'create',
            newValue: $project->toArray(),
            status: 'success'
        );

        return $project;
    }

    public function update(Project $project, array $data): Project
    {
        $before = $project->toArray();
        $updated = $this->projects->update($project, $data);

        $this->activityLogger->record(
            module: Module::PROJECTS,
            action: 'update',
            previousValue: $before,
            newValue: $updated->toArray(),
            status: 'success'
        );

        return $updated;
    }

    public function delete(Project $project): bool
    {
        $before = $project->toArray();
        $deleted = $this->projects->delete($project);

        $this->activityLogger->record(
            module: Module::PROJECTS,
            action: 'delete',
            previousValue: $before,
            status: $deleted ? 'success' : 'failed'
        );

        return $deleted;
    }
}

