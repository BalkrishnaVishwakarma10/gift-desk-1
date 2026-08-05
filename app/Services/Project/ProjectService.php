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
        $this->processPlantItems($data);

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
        $this->processPlantItems($data);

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

    private function processPlantItems(array &$data): void
    {
        if (isset($data['project_requirements']) && is_array($data['project_requirements'])) {
            $cleanedReqs = [];
            $plantItems  = [];
            $plantNames  = [];
            $brandingArr = [];

            foreach ($data['project_requirements'] as $req) {
                $category = trim((string) ($req['category'] ?? ''));
                $name     = trim((string) ($req['name'] ?? ''));
                $quantity = max(0, (int) ($req['quantity'] ?? 0));

                if ($category !== '' && $name !== '') {
                    $cleanedReqs[] = [
                        'category' => $category,
                        'name'     => $name,
                        'quantity' => $quantity,
                    ];

                    if ($category === 'plants_name') {
                        $plantItems[] = ['name' => $name, 'quantity' => $quantity];
                        $plantNames[] = $name;
                    } elseif ($category === 'master_box_type') {
                        $data['box_type'] = $name;
                    } elseif ($category === 'sub_box_type') {
                        $data['sub_box_type'] = $name;
                    } elseif ($category === 'pot_size') {
                        $data['pot_size'] = $name;
                    } elseif ($category === 'pot_type') {
                        $data['pot_type'] = $name;
                    } elseif ($category === 'brandings') {
                        $brandingArr[] = $name;
                    } elseif ($category === 'box_pack_size') {
                        $data['box_pack_size'] = max(1, $quantity > 0 ? $quantity : (int)$name);
                    }
                }
            }

            $data['project_requirements'] = $cleanedReqs;
            if (!empty($plantItems)) {
                $data['plant_items'] = $plantItems;
            }
            if (!empty($plantNames)) {
                $data['product_name'] = implode(', ', $plantNames);
            }
            if (!empty($brandingArr)) {
                $data['branding'] = array_unique($brandingArr);
            }
        }

        if (empty($data['box_pack_size'])) {
            $data['box_pack_size'] = 1;
        }

        if (isset($data['plant_items']) && is_array($data['plant_items'])) {
            $cleaned = [];
            $names = [];
            foreach ($data['plant_items'] as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                $qty  = (int) ($item['quantity'] ?? 0);
                if ($name !== '') {
                    $cleaned[] = [
                        'name' => $name,
                        'quantity' => max(0, $qty),
                    ];
                    $names[] = $name;
                }
            }
            $data['plant_items'] = $cleaned;
            if (!empty($names)) {
                $data['product_name'] = implode(', ', $names);
            }
        }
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

