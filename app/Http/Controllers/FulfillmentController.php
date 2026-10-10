<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectProcurementLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

final class FulfillmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Project::query()->with(['fulfillment', 'orders']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('client_name', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->whereHas('fulfillment', function ($q) use ($status) {
                $q->where('fulfillment_status', $status);
            });
        }

        $projects = $query->orderByDesc('created_at')->paginate(15);

        // Ensure fulfillment record exists for all displayed projects
        foreach ($projects as $project) {
            $project->getOrCreateFulfillment();
        }

        // Summary Statistics across all projects
        $allProjects = Project::query()->with(['fulfillment', 'orders'])->get();
        $totalProjectsCount = $allProjects->count();
        $totalTargetPlants = 0;
        $totalPurchasedPlants = 0;
        $totalOrdersCount = 0;
        $totalShippedOrders = 0;

        foreach ($allProjects as $p) {
            $f = $p->getOrCreateFulfillment();
            $totalTargetPlants += $f->target_plants_count;
            $totalPurchasedPlants += $f->purchased_plants_count;
            $ordersCount = $p->orders->count();
            $totalOrdersCount += $ordersCount;
            $totalShippedOrders += $p->orders->whereIn('shipment_status', ['booked', 'manifested', 'in_transit', 'delivered'])->count();
        }

        $plantProgressPercent = $totalTargetPlants > 0 ? (int) min(100, round(($totalPurchasedPlants / $totalTargetPlants) * 100)) : 100;
        $dispatchProgressPercent = $totalOrdersCount > 0 ? (int) min(100, round(($totalShippedOrders / $totalOrdersCount) * 100)) : 0;

        return view('fulfillment.index', compact(
            'projects',
            'totalProjectsCount',
            'totalTargetPlants',
            'totalPurchasedPlants',
            'plantProgressPercent',
            'totalOrdersCount',
            'totalShippedOrders',
            'dispatchProgressPercent'
        ));
    }

    public function show(Project $project): View
    {
        $project->load(['orders', 'procurementLogs.user']);
        $fulfillment = $project->getOrCreateFulfillment();

        // Calculate shipping breakdown for all lifecycle statuses
        $totalOrders = $project->orders->count();
        $unbooked = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['not_booked', 'ready_for_packing', 'pending', ''], true) || empty($o->shipment_status))->count();
        $booked = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['booked', 'manifest_pending'], true))->count();
        $manifested = $project->orders->filter(fn ($o) => strtolower((string) $o->shipment_status) === 'manifested')->count();
        $inTransit = $project->orders->filter(fn ($o) => strtolower((string) $o->shipment_status) === 'in_transit')->count();
        $ofd = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['ofd', 'out_for_delivery'], true))->count();
        $ndr = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['ndr', 'undelivered', 'delivery_attempted'], true))->count();
        $delivered = $project->orders->filter(fn ($o) => strtolower((string) $o->shipment_status) === 'delivered')->count();
        $rto = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['rto', 'returned'], true))->count();
        $cancelled = $project->orders->filter(fn ($o) => in_array(strtolower((string) $o->shipment_status), ['cancelled', 'canceled'], true))->count();

        return view('fulfillment.show', compact(
            'project',
            'fulfillment',
            'totalOrders',
            'unbooked',
            'booked',
            'manifested',
            'inTransit',
            'ofd',
            'ndr',
            'delivered',
            'rto',
            'cancelled'
        ));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'target_plants_count' => ['nullable', 'integer', 'min:0'],
            'purchased_plants_count' => ['nullable', 'integer', 'min:0'],
            'plants_notes' => ['nullable', 'string'],
            'pot_type' => ['nullable', 'string', 'max:100'],
            'pot_size' => ['nullable', 'string', 'max:100'],
            'pot_color' => ['nullable', 'string', 'max:100'],
            'target_pots_count' => ['nullable', 'integer', 'min:0'],
            'purchased_pots_count' => ['nullable', 'integer', 'min:0'],
            'box_type' => ['nullable', 'string', 'max:100'],
            'sub_box_type' => ['nullable', 'string', 'max:100'],
            'target_boxes_count' => ['nullable', 'integer', 'min:0'],
            'purchased_boxes_count' => ['nullable', 'integer', 'min:0'],
            'packaging_notes' => ['nullable', 'string'],
            'branding_status' => ['nullable', 'array'],
            'requirements_progress' => ['nullable', 'array'],
            'fulfillment_status' => ['required', 'string', 'in:planning,in_procurement,ready_for_dispatch,partially_shipped,completed'],
        ]);

        $fulfillment = $project->getOrCreateFulfillment();

        if (isset($validated['requirements_progress']) && is_array($validated['requirements_progress'])) {
            $plantPurchased = 0;
            $potPurchased = 0;
            $boxPurchased = 0;

            foreach ($validated['requirements_progress'] as $reqProg) {
                $cat = $reqProg['category'] ?? '';
                $pQty = max(0, (int) ($reqProg['purchased_qty'] ?? 0));
                if ($cat === 'plants_name') {
                    $plantPurchased += $pQty;
                } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
                    $potPurchased = max($potPurchased, $pQty);
                } elseif (in_array($cat, ['master_box_type', 'sub_box_type'])) {
                    $boxPurchased = max($boxPurchased, $pQty);
                }
            }

            if ($plantPurchased > 0) {
                $validated['purchased_plants_count'] = $plantPurchased;
            }
            if ($potPurchased > 0) {
                $validated['purchased_pots_count'] = $potPurchased;
            }
            if ($boxPurchased > 0) {
                $validated['purchased_boxes_count'] = $boxPurchased;
            }
        }

        $fulfillment->update($validated);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', 'Project fulfillment details updated successfully.');
    }

    public function storeRequirement(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'purchased_qty' => ['nullable', 'integer', 'min:0'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $qty = (int) $validated['quantity'];
        $purchasedQty = isset($validated['purchased_qty']) ? max(0, (int) $validated['purchased_qty']) : 0;
        $unitPrice = isset($validated['amount_per_unit']) ? (float) $validated['amount_per_unit'] : 0.00;
        $totalAmount = isset($validated['total_amount']) && (float) $validated['total_amount'] > 0
            ? (float) $validated['total_amount']
            : ($unitPrice * $purchasedQty);

        $reqs = $project->requirements_list;
        $reqs[] = [
            'category' => $validated['category'],
            'name' => $validated['name'],
            'quantity' => $qty,
            'purchased_qty' => $purchasedQty,
            'amount_per_unit' => $unitPrice,
            'total_amount' => $totalAmount,
        ];

        $project->project_requirements = array_values($reqs);
        $project->save();

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Requirement '{$validated['name']}' added successfully.");
    }

    public function updateRequirement(Request $request, Project $project, int $index): RedirectResponse
    {
        $reqs = $project->requirements_list;

        if (! isset($reqs[$index])) {
            abort(404, 'Requirement item not found.');
        }

        $existing = $reqs[$index];

        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:50'],
            'name' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'purchased_qty' => ['nullable', 'integer', 'min:0'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $category = ! empty($validated['category']) ? $validated['category'] : ($existing['category'] ?? 'other');
        $name = ! empty($validated['name']) ? $validated['name'] : ($existing['name'] ?? '');
        $qty = ! empty($validated['quantity']) ? (int) $validated['quantity'] : (int) ($existing['quantity'] ?? 1);

        $oldName = $existing['name'] ?? '';
        $hasProcurementInputs = $request->has('purchased_qty') || $request->has('total_amount') || $request->has('amount_per_unit');

        $purchasedQty = isset($validated['purchased_qty']) 
            ? max(0, (int) $validated['purchased_qty']) 
            : max(0, (int) ($existing['purchased_qty'] ?? 0));
        $unitPrice = isset($validated['amount_per_unit']) 
            ? (float) $validated['amount_per_unit'] 
            : (float) ($existing['amount_per_unit'] ?? 0.00);
        $totalAmount = isset($validated['total_amount']) && (float) $validated['total_amount'] > 0
            ? (float) $validated['total_amount']
            : ($hasProcurementInputs ? ($unitPrice * $purchasedQty) : (float) ($existing['total_amount'] ?? 0.00));

        $reqs[$index] = [
            'category' => $category,
            'name' => $name,
            'quantity' => $qty,
            'purchased_qty' => $purchasedQty,
            'amount_per_unit' => $unitPrice,
            'total_amount' => $totalAmount,
        ];

        $project->project_requirements = array_values($reqs);
        $project->save();

        // Map requirement category to procurement log category
        $catMap = [
            'plants_name' => 'plants',
            'pot_type' => 'pots',
            'pot_size' => 'pots',
            'master_box_type' => 'boxes',
            'sub_box_type' => 'boxes',
            'box_pack_size' => 'boxes',
            'brandings' => 'branding',
            'other' => 'other',
        ];
        $logCat = $catMap[$category] ?? 'other';

        // Extract base specification name if formatted as "Name (Size: ...)"
        $specName = $name;
        if (preg_match('/^(.*?)\s*\((?:Size:\s*)?[^)]+\)$/i', $name, $matches)) {
            $specName = trim($matches[1]);
        }

        // Update or create procurement logs so that the log entries and Total Spend match the edited data exactly
        $existingLogs = $project->procurementLogs()
            ->where(function ($q) use ($name, $oldName, $specName) {
                $q->where('item_name', $name);
                if ($oldName !== '' && strcasecmp($oldName, $name) !== 0) {
                    $q->orWhere('item_name', $oldName);
                }
                if ($specName !== '' && strcasecmp($specName, $name) !== 0) {
                    $q->orWhere('item_name', $specName);
                }
            })
            ->orderBy('id', 'asc')
            ->get();

        if ($existingLogs->isNotEmpty()) {
            if ($hasProcurementInputs) {
                if ($purchasedQty > 0 || $totalAmount > 0) {
                    // Update the first log with the exact new values
                    $firstLog = $existingLogs->first();
                    $firstLog->update([
                        'category' => $logCat,
                        'item_name' => $name,
                        'quantity_added' => $purchasedQty,
                        'amount_per_unit' => $unitPrice,
                        'other_expenses' => 0.00,
                        'total_amount' => $totalAmount,
                    ]);

                    // Delete any remaining duplicate logs for this item so the total matches exactly
                    if ($existingLogs->count() > 1) {
                        $project->procurementLogs()
                            ->whereIn('id', $existingLogs->slice(1)->pluck('id'))
                            ->delete();
                    }
                } else {
                    // If user set procured qty and spend to 0, delete logs for this item
                    $project->procurementLogs()
                        ->whereIn('id', $existingLogs->pluck('id'))
                        ->delete();
                }
            } else {
                // If only renaming/updating target definition, cascade item_name and category to logs
                foreach ($existingLogs as $logItem) {
                    $logItem->update([
                        'category' => $logCat,
                        'item_name' => $name,
                    ]);
                }
            }
        } elseif ($hasProcurementInputs && ($purchasedQty > 0 || $totalAmount > 0)) {
            // No log exists yet, create one so it's logged and included in total spend
            $project->procurementLogs()->create([
                'user_id' => Auth::id(),
                'category' => $logCat,
                'item_name' => $name,
                'quantity_added' => $purchasedQty,
                'amount_per_unit' => $unitPrice,
                'other_expenses' => 0.00,
                'total_amount' => $totalAmount,
                'notes' => 'Updated from requirement procurement',
            ]);
        }

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement details for '{$name}' updated successfully.");
    }

    public function resetRequirement(Project $project, int $index): RedirectResponse
    {
        $reqs = $project->requirements_list;

        if (! isset($reqs[$index])) {
            abort(404, 'Requirement item not found.');
        }

        $reqName = $reqs[$index]['name'] ?? '';

        // Reset procured progress and spend on the requirement itself while preserving specification and target quantity
        $reqs[$index]['purchased_qty'] = 0;
        $reqs[$index]['amount_per_unit'] = 0.00;
        $reqs[$index]['total_amount'] = 0.00;

        $project->project_requirements = array_values($reqs);
        $project->save();

        // Extract base specification name if formatted as "Name (Size: ...)" or "Name (...)"
        $specName = $reqName;
        if (preg_match('/^(.*?)\s*\((?:Size:\s*)?[^)]+\)$/i', $reqName, $matches)) {
            $specName = trim($matches[1]);
        }

        // Delete any procurement logs associated with this requirement item
        if ($reqName !== '') {
            $project->procurementLogs()
                ->where(function ($q) use ($reqName, $specName) {
                    $q->where('item_name', $reqName);
                    if ($specName !== '' && strcasecmp($specName, $reqName) !== 0) {
                        $q->orWhere('item_name', $specName);
                    }
                })
                ->delete();
        }

        // Re-synchronize fulfillment and progress structure
        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Requirement '{$reqName}' has been reset. Procured quantity and spend amount are reset to zero.");
    }

    public function destroyRequirement(Project $project, int $index): RedirectResponse
    {
        $reqs = $project->requirements_list;

        if (! isset($reqs[$index])) {
            abort(404, 'Requirement item not found.');
        }

        $deletedItem = $reqs[$index];
        array_splice($reqs, $index, 1);

        $project->project_requirements = array_values($reqs);
        $project->save();

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Requirement '{$deletedItem['name']}' deleted successfully.");
    }

    public function logProcurement(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:plants,pots,boxes,branding,other'],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity_added' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'other_expenses' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $qty = (int) $validated['quantity_added'];
        $unitPrice = isset($validated['amount_per_unit']) ? (float) $validated['amount_per_unit'] : 0.00;
        $otherExpenses = isset($validated['other_expenses']) ? (float) $validated['other_expenses'] : 0.00;
        $totalAmount = isset($validated['total_amount']) && (float) $validated['total_amount'] > 0
            ? (float) $validated['total_amount']
            : (($qty * $unitPrice) + $otherExpenses);

        if ($unitPrice <= 0 && $qty > 0 && $totalAmount > 0) {
            $unitPrice = round(max(0.0, ($totalAmount - $otherExpenses)) / $qty, 2);
        }

        $project->procurementLogs()->create([
            'user_id' => Auth::id(),
            'category' => $validated['category'],
            'item_name' => $validated['item_name'],
            'quantity_added' => $qty,
            'amount_per_unit' => $unitPrice,
            'other_expenses' => $otherExpenses,
            'total_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement entry logged: +{$qty} {$validated['item_name']}.");
    }

    public function updateProcurementLog(Request $request, Project $project, ProjectProcurementLog $log): RedirectResponse
    {
        if ($log->project_id !== $project->id) {
            abort(404);
        }

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:plants,pots,boxes,branding,other'],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity_added' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'other_expenses' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $qty = (int) $validated['quantity_added'];
        $unitPrice = isset($validated['amount_per_unit']) ? (float) $validated['amount_per_unit'] : 0.00;
        $otherExpenses = isset($validated['other_expenses']) ? (float) $validated['other_expenses'] : 0.00;
        $totalAmount = isset($validated['total_amount']) && (float) $validated['total_amount'] > 0
            ? (float) $validated['total_amount']
            : (($qty * $unitPrice) + $otherExpenses);

        if ($unitPrice <= 0 && $qty > 0 && $totalAmount > 0) {
            $unitPrice = round(max(0.0, ($totalAmount - $otherExpenses)) / $qty, 2);
        }

        $log->update([
            'category' => $validated['category'],
            'item_name' => $validated['item_name'],
            'quantity_added' => $qty,
            'amount_per_unit' => $unitPrice,
            'other_expenses' => $otherExpenses,
            'total_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement entry updated: {$validated['item_name']}.");
    }

    public function deleteProcurementLog(Project $project, ProjectProcurementLog $log): RedirectResponse
    {
        if ($log->project_id !== $project->id) {
            abort(404);
        }

        $itemName = $log->item_name;
        $qty = $log->quantity_added;
        $log->delete();

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement entry deleted: {$qty} {$itemName}.");
    }

    private function syncFulfillmentFromLogs(Project $project): void
    {
        $fulfillment = $project->getOrCreateFulfillment();
        $logs = $project->procurementLogs()->orderBy('created_at')->get();

        // Build base progress structure from project requirements list
        $reqsList = $project->requirements_list;
        $progress = [];

        foreach ($reqsList as $idx => $req) {
            $progress[$idx] = [
                'category' => $req['category'] ?? '',
                'name' => $req['name'] ?? '',
                'target_qty' => max(0, (int) ($req['quantity'] ?? 0)),
                'purchased_qty' => 0,
                'spend_amount' => 0.00,
            ];
        }

        $categoryToReqCategory = [
            'plants' => 'plants_name',
            'pots' => 'pot_type',
            'boxes' => 'master_box_type',
            'branding' => 'brandings',
            'other' => 'other',
        ];

        // Track which requirement indices have matching procurement logs
        $hasLogsForIndex = [];

        // Aggregate all procurement logs into progress items
        foreach ($logs as $log) {
            $logCat = strtolower((string) $log->category);
            $logItemName = trim((string) $log->item_name);
            $qty = (int) $log->quantity_added;
            $amount = (float) ($log->total_amount ?? 0.00);

            $matched = false;
            foreach ($progress as $pIdx => &$progItem) {
                $progName = trim((string) ($progItem['name'] ?? ''));
                $progBase = trim(preg_replace('/\s*\([^)]*\)$/', '', $progName));
                $logBase = trim(preg_replace('/\s*\([^)]*\)$/', '', $logItemName));

                if (strcasecmp($progName, $logItemName) === 0 || ($progBase !== '' && strcasecmp($progBase, $logBase) === 0)) {
                    $progItem['purchased_qty'] += $qty;
                    $progItem['spend_amount'] += $amount;
                    $hasLogsForIndex[$pIdx] = true;
                    $matched = true;
                    break;
                }
            }
            unset($progItem);

            if (! $matched) {
                $reqCat = $categoryToReqCategory[$logCat] ?? 'other';
                $progress[] = [
                    'category' => $reqCat,
                    'name' => $logItemName,
                    'target_qty' => 0,
                    'purchased_qty' => $qty,
                    'spend_amount' => $amount,
                ];
            }
        }

        // For requirements that do NOT have procurement logs, preserve direct requirement values
        foreach ($reqsList as $idx => $req) {
            if (! isset($hasLogsForIndex[$idx])) {
                $progress[$idx]['purchased_qty'] = max(0, (int) ($req['purchased_qty'] ?? 0));
                $progress[$idx]['spend_amount'] = (float) ($req['total_amount'] ?? 0.00);
            } else {
                // If logs exist, synchronize reqsList values to match the actual aggregated logs
                $reqsList[$idx]['purchased_qty'] = $progress[$idx]['purchased_qty'];
                $reqsList[$idx]['total_amount'] = $progress[$idx]['spend_amount'];
                if ($progress[$idx]['purchased_qty'] > 0 && $progress[$idx]['spend_amount'] > 0) {
                    $reqsList[$idx]['amount_per_unit'] = round($progress[$idx]['spend_amount'] / $progress[$idx]['purchased_qty'], 2);
                }
            }
        }

        $project->project_requirements = array_values($reqsList);
        $project->save();

        // Calculate summary counts across all progress items
        $plantPurchased = 0;
        $potPurchased = 0;
        $boxPurchased = 0;

        foreach ($progress as $progItem) {
            $cat = $progItem['category'] ?? '';
            $q = (int) ($progItem['purchased_qty'] ?? 0);
            if ($cat === 'plants_name') {
                $plantPurchased += $q;
            } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
                $potPurchased = max($potPurchased, $q);
            } elseif (in_array($cat, ['master_box_type', 'sub_box_type', 'box_pack_size'])) {
                $boxPurchased = max($boxPurchased, $q);
            }
        }

        // Calculate target counts from requirements_list
        $targetPlants = 0;
        $targetPots = 0;
        $targetBoxes = 0;

        foreach ($reqsList as $r) {
            $cat = $r['category'] ?? '';
            $q = max(0, (int) ($r['quantity'] ?? 0));
            if ($cat === 'plants_name') {
                $targetPlants += $q;
            } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
                $targetPots = max($targetPots, $q);
            } elseif (in_array($cat, ['master_box_type', 'sub_box_type'])) {
                $targetBoxes = max($targetBoxes, $q);
            }
        }

        if ($targetPlants > 0) {
            $fulfillment->target_plants_count = $targetPlants;
        }
        if ($targetPots > 0) {
            $fulfillment->target_pots_count = $targetPots;
        }
        if ($targetBoxes > 0) {
            $fulfillment->target_boxes_count = $targetBoxes;
        }

        $fulfillment->requirements_progress = $progress;
        $fulfillment->purchased_plants_count = $plantPurchased;
        $fulfillment->purchased_pots_count = $potPurchased;
        $fulfillment->purchased_boxes_count = $boxPurchased;
        $fulfillment->save();
    }
}
