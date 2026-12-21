<?php

declare(strict_types=1);

namespace App\Services\Project;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Project;
use App\Services\Contracts\ProjectServiceInterface;
use App\Services\Logging\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProjectService implements ProjectServiceInterface
{
    public function __construct(
        private readonly ProjectRepositoryInterface $projects,
        private readonly ActivityLogger $activityLogger
    ) {}

    public function paginate(string $term = '', ?string $status = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->projects->search($term, $status, $perPage);
    }

    public function create(array $data): Project
    {
        $this->processPlantItems($data);

        if (empty($data['code'])) {
            $data['code'] = 'PRJ-'.strtoupper(Str::random(8));
            while (Project::query()->where('code', $data['code'])->exists()) {
                $data['code'] = 'PRJ-'.strtoupper(Str::random(8));
            }
        }

        $project = $this->projects->create($data);

        return $project;
    }

    public function update(Project $project, array $data): Project
    {
        $this->processPlantItems($data, is_array($project->project_requirements) ? $project->project_requirements : []);

        $before = $project->toArray();
        $updated = $this->projects->update($project, $data);

        if (array_key_exists('amount', $data) || array_key_exists('box_pack_size', $data)) {
            $itemAmount = array_key_exists('amount', $data) ? (float) $data['amount'] : (float) $project->amount;
            $packSize = array_key_exists('box_pack_size', $data) ? max(1, (int) $data['box_pack_size']) : max(1, (int) ($project->box_pack_size ?? 1));
            $orderAmount = $itemAmount * $packSize;

            // Sync new calculated order amount (amount per item x box pack size) to all orders
            Order::query()
                ->where('project_id', $project->id)
                ->update(['amount' => $orderAmount]);

            $orderIds = Order::query()->where('project_id', $project->id)->pluck('id');
            if ($orderIds->isNotEmpty()) {
                OrderItem::query()
                    ->whereIn('order_id', $orderIds)
                    ->update([
                        'unit_price' => $itemAmount,
                        'line_total' => DB::raw("quantity * {$itemAmount}"),
                    ]);
            }

            $unbookedOrders = Order::query()
                ->where('project_id', $project->id)
                ->where(function ($q) {
                    $q->whereNull('shipment_status')->orWhere('shipment_status', 'not_booked');
                })
                ->get();

            foreach ($unbookedOrders as $uOrder) {
                $uOrder->ensureItemsSynced($uOrder->box_pack_size === null);
            }
        }

        return $updated;
    }

    private function processPlantItems(array &$data, array $existingRequirements = []): void
    {
        if (isset($data['project_requirements']) && is_array($data['project_requirements'])) {
            $cleanedReqs = [];
            $plantItems = [];
            $plantNames = [];
            $brandingArr = [];
            $usedExistingIndices = [];

            foreach ($data['project_requirements'] as $reqIdx => $req) {
                $category = trim((string) ($req['category'] ?? ''));
                $name = trim((string) ($req['name'] ?? ''));
                $quantity = max(0, (int) ($req['quantity'] ?? 0));

                if ($category !== '' && $name !== '') {
                    $reqEntry = [
                        'category' => $category,
                        'name' => $name,
                        'quantity' => $quantity,
                    ];

                    // Preserve existing procurement spend metadata when updating a project
                    $matchedExisting = null;
                    if (
                        isset($existingRequirements[$reqIdx])
                        && ! in_array($reqIdx, $usedExistingIndices, true)
                        && strcasecmp((string) ($existingRequirements[$reqIdx]['category'] ?? ''), $category) === 0
                        && strcasecmp(trim((string) ($existingRequirements[$reqIdx]['name'] ?? '')), $name) === 0
                    ) {
                        $matchedExisting = $existingRequirements[$reqIdx];
                        $usedExistingIndices[] = $reqIdx;
                    } else {
                        foreach ($existingRequirements as $eIdx => $eReq) {
                            if (in_array($eIdx, $usedExistingIndices, true)) {
                                continue;
                            }
                            if (
                                strcasecmp((string) ($eReq['category'] ?? ''), $category) === 0
                                && strcasecmp(trim((string) ($eReq['name'] ?? '')), $name) === 0
                            ) {
                                $matchedExisting = $eReq;
                                $usedExistingIndices[] = $eIdx;
                                break;
                            }
                        }
                    }

                    if ($matchedExisting !== null) {
                        foreach (['purchased_qty', 'amount_per_unit', 'total_amount'] as $spendKey) {
                            if (array_key_exists($spendKey, $matchedExisting)) {
                                $reqEntry[$spendKey] = $matchedExisting[$spendKey];
                            }
                        }
                    }

                    $cleanedReqs[] = $reqEntry;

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
                        $data['box_pack_size'] = max(1, $quantity > 0 ? $quantity : (int) $name);
                    }
                }
            }

            $data['project_requirements'] = $cleanedReqs;
            if (! empty($plantItems)) {
                $data['plant_items'] = $plantItems;
            }
            if (! empty($plantNames)) {
                $data['product_name'] = implode(', ', $plantNames);
            }
            if (! empty($brandingArr)) {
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
                $qty = (int) ($item['quantity'] ?? 0);
                if ($name !== '') {
                    $cleaned[] = [
                        'name' => $name,
                        'quantity' => max(0, $qty),
                    ];
                    $names[] = $name;
                }
            }
            $data['plant_items'] = $cleaned;
            if (! empty($names)) {
                $data['product_name'] = implode(', ', $names);
            }
        }
    }

    public function delete(Project $project): bool
    {
        $before = $project->toArray();
        $deleted = $this->projects->delete($project);

        return $deleted;
    }
}
