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
        $this->syncFulfillmentFromLogs($project);
        $fulfillment->refresh();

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

            $reqsList = $project->requirements_list;
            $hasExplicitReqs = is_array($project->project_requirements);

            foreach ($validated['requirements_progress'] as $idx => $reqProg) {
                $cat = $reqProg['category'] ?? '';
                $pQty = max(0, (int) ($reqProg['purchased_qty'] ?? 0));
                $spendAmt = isset($reqProg['spend_amount']) ? (float) $reqProg['spend_amount'] : null;

                if ($cat === 'plants_name') {
                    $plantPurchased += $pQty;
                } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
                    $potPurchased = max($potPurchased, $pQty);
                } elseif (in_array($cat, ['master_box_type', 'sub_box_type'])) {
                    $boxPurchased = max($boxPurchased, $pQty);
                }

                if (isset($reqsList[$idx])) {
                    $unitPrice = (float) ($reqsList[$idx]['amount_per_unit'] ?? 0);
                    $reqsList[$idx]['purchased_qty'] = $pQty;
                    if ($spendAmt !== null && $spendAmt > 0) {
                        $reqsList[$idx]['total_amount'] = $spendAmt;
                    } elseif ($unitPrice > 0) {
                        $reqsList[$idx]['total_amount'] = round($pQty * $unitPrice, 2);
                    }

                    // Keep existing logs in sync so old values are replaced
                    $reqName = $reqsList[$idx]['name'] ?? '';
                    if ($reqName !== '') {
                        $existingLogs = $project->procurementLogs()
                            ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($reqName))])
                            ->get();

                        if ($existingLogs->isNotEmpty()) {
                            $firstLog = $existingLogs->first();
                            if ($existingLogs->count() > 1) {
                                $project->procurementLogs()
                                    ->whereIn('id', $existingLogs->pluck('id'))
                                    ->where('id', '!=', $firstLog->id)
                                    ->delete();
                            }
                            $firstLog->update([
                                'quantity_added' => $pQty,
                                'amount_per_unit' => $unitPrice,
                                'total_amount' => $reqsList[$idx]['total_amount'] ?? 0.00,
                            ]);
                        }
                    }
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

            if ($hasExplicitReqs || count($reqsList) > 0) {
                $project->project_requirements = array_values($reqsList);
                $project->save();
            }
        }

        $fulfillment->update($validated);
        $this->syncFulfillmentFromLogs($project);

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
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'purchased_qty' => ['nullable', 'integer', 'min:0'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $reqs = $project->requirements_list;

        if (! isset($reqs[$index])) {
            abort(404, 'Requirement item not found.');
        }

        $oldName = $reqs[$index]['name'] ?? '';
        $qty = (int) $validated['quantity'];
        $purchasedQty = isset($validated['purchased_qty']) ? max(0, (int) $validated['purchased_qty']) : 0;
        $unitPrice = isset($validated['amount_per_unit']) ? (float) $validated['amount_per_unit'] : 0.00;
        $totalAmount = isset($validated['total_amount']) && (float) $validated['total_amount'] > 0
            ? (float) $validated['total_amount']
            : ($unitPrice * $purchasedQty);

        $reqs[$index] = [
            'category' => $validated['category'],
            'name' => $validated['name'],
            'quantity' => $qty,
            'purchased_qty' => $purchasedQty,
            'amount_per_unit' => $unitPrice,
            'total_amount' => $totalAmount,
        ];

        $project->project_requirements = array_values($reqs);
        $project->save();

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

        // Update existing procurement logs for this item so the old values are REPLACED by new values
        $existingLogs = $project->procurementLogs()
            ->where(function ($query) use ($oldName, $validated) {
                $query->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($oldName))])
                    ->orWhereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($validated['name']))]);
            })->get();

        if ($existingLogs->isNotEmpty()) {
            $firstLog = $existingLogs->first();
            if ($existingLogs->count() > 1) {
                $project->procurementLogs()
                    ->whereIn('id', $existingLogs->pluck('id'))
                    ->where('id', '!=', $firstLog->id)
                    ->delete();
            }

            $firstLog->update([
                'item_name' => $validated['name'],
                'category' => $catMap[$validated['category']] ?? 'other',
                'quantity_added' => $purchasedQty,
                'amount_per_unit' => $unitPrice,
                'total_amount' => $totalAmount,
            ]);
        }

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Requirement item '{$validated['name']}' updated successfully.");
    }

    public function resetRequirement(Project $project, int $index): RedirectResponse
    {
        $reqs = $project->requirements_list;

        if (! isset($reqs[$index])) {
            abort(404, 'Requirement item not found.');
        }

        $itemName = trim((string) ($reqs[$index]['name'] ?? ''));

        // Reset procured quantity and total amount back to 0, keeping the requirement item intact in the project
        $reqs[$index]['purchased_qty'] = 0;
        $reqs[$index]['total_amount'] = 0.00;

        $project->project_requirements = array_values($reqs);
        $project->save();

        // Also clean up any procurement logs associated with this requirement item
        if ($itemName !== '') {
            $project->procurementLogs()
                ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower($itemName)])
                ->delete();
        }

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement for '{$itemName}' has been reset to 0.");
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

        $project->procurementLogs()->create([
            'user_id' => Auth::id(),
            'category' => $validated['category'],
            'item_name' => $validated['item_name'],
            'quantity_added' => $validated['quantity_added'],
            'amount_per_unit' => $validated['amount_per_unit'] ?? 0.00,
            'other_expenses' => $validated['other_expenses'] ?? 0.00,
            'total_amount' => $validated['total_amount'] ?? 0.00,
            'notes' => $validated['notes'] ?? null,
        ]);

        // If this log corresponds to a requirement, update its purchased_qty and spend in requirements_list
        $reqsList = $project->requirements_list;
        $updatedReqs = false;
        foreach ($reqsList as $idx => $r) {
            if (strcasecmp(trim((string) ($r['name'] ?? '')), trim($validated['item_name'])) === 0) {
                $totalQtyForLog = (int) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($validated['item_name']))])
                    ->sum('quantity_added');
                $totalAmtForLog = (float) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($validated['item_name']))])
                    ->sum('total_amount');

                $reqsList[$idx]['purchased_qty'] = $totalQtyForLog;
                $reqsList[$idx]['total_amount'] = $totalAmtForLog;
                $updatedReqs = true;
            }
        }
        if ($updatedReqs) {
            $project->project_requirements = array_values($reqsList);
            $project->save();
        }

        $this->syncFulfillmentFromLogs($project);

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement entry logged: +{$validated['quantity_added']} {$validated['item_name']}.");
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

        $log->update([
            'category' => $validated['category'],
            'item_name' => $validated['item_name'],
            'quantity_added' => $validated['quantity_added'],
            'amount_per_unit' => $validated['amount_per_unit'] ?? 0.00,
            'other_expenses' => $validated['other_expenses'] ?? 0.00,
            'total_amount' => $validated['total_amount'] ?? 0.00,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Also update matching project requirement item in project_requirements if exists
        $reqsList = $project->requirements_list;
        $updatedReqs = false;
        foreach ($reqsList as $idx => $r) {
            if (strcasecmp(trim((string) ($r['name'] ?? '')), trim($validated['item_name'])) === 0) {
                $totalQtyForLog = (int) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($validated['item_name']))])
                    ->sum('quantity_added');
                $totalAmtForLog = (float) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($validated['item_name']))])
                    ->sum('total_amount');

                $reqsList[$idx]['purchased_qty'] = $totalQtyForLog;
                $reqsList[$idx]['amount_per_unit'] = (float) ($validated['amount_per_unit'] ?? 0.00);
                $reqsList[$idx]['total_amount'] = $totalAmtForLog;
                $updatedReqs = true;
            }
        }
        if ($updatedReqs) {
            $project->project_requirements = array_values($reqsList);
            $project->save();
        }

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

        // Also update matching requirement in requirements_list
        $reqsList = $project->requirements_list;
        $updatedReqs = false;
        foreach ($reqsList as $idx => $r) {
            if (strcasecmp(trim((string) ($r['name'] ?? '')), trim($itemName)) === 0) {
                $totalQtyForLog = (int) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($itemName))])
                    ->sum('quantity_added');
                $totalAmtForLog = (float) $project->procurementLogs()
                    ->whereRaw('LOWER(TRIM(item_name)) = ?', [strtolower(trim($itemName))])
                    ->sum('total_amount');

                $reqsList[$idx]['purchased_qty'] = $totalQtyForLog;
                $reqsList[$idx]['total_amount'] = $totalAmtForLog;
                $updatedReqs = true;
            }
        }
        if ($updatedReqs) {
            $project->project_requirements = array_values($reqsList);
            $project->save();
        }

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

        // Check which requirement names have matching logs
        $logGroups = [];
        foreach ($logs as $log) {
            $logCat = strtolower((string) $log->category);
            $logItemName = strtolower(trim((string) $log->item_name));
            if (! isset($logGroups[$logItemName])) {
                $logGroups[$logItemName] = [
                    'category' => $logCat,
                    'item_name' => trim((string) $log->item_name),
                    'total_qty' => 0,
                    'total_amount' => 0.0,
                ];
            }
            $logGroups[$logItemName]['total_qty'] += (int) $log->quantity_added;
            $logGroups[$logItemName]['total_amount'] += (float) ($log->total_amount ?? 0.0);
        }

        $usedLogKeys = [];

        foreach ($reqsList as $idx => $req) {
            $reqName = trim((string) ($req['name'] ?? ''));
            $reqNameKey = strtolower($reqName);
            $targetQty = max(0, (int) ($req['quantity'] ?? 0));

            if (isset($logGroups[$reqNameKey])) {
                // If logs exist for this requirement, the logs define the purchased quantity & spend
                $purchasedQty = $logGroups[$reqNameKey]['total_qty'];
                $spendAmount = $logGroups[$reqNameKey]['total_amount'];
                $usedLogKeys[$reqNameKey] = true;
            } else {
                // Otherwise, use the requirement's own directly stored purchased qty & spend
                $purchasedQty = max(0, (int) ($req['purchased_qty'] ?? 0));
                $spendAmount = (float) ($req['total_amount'] ?? 0.00);
            }

            $progress[$idx] = [
                'category' => $req['category'] ?? '',
                'name' => $reqName,
                'target_qty' => $targetQty,
                'purchased_qty' => $purchasedQty,
                'spend_amount' => $spendAmount,
            ];
        }

        $categoryToReqCategory = [
            'plants' => 'plants_name',
            'pots' => 'pot_type',
            'boxes' => 'master_box_type',
            'branding' => 'brandings',
            'other' => 'other',
        ];

        // Standalone logs that don't match any configured project requirement item
        foreach ($logGroups as $logKey => $logData) {
            if (! isset($usedLogKeys[$logKey])) {
                $reqCat = $categoryToReqCategory[$logData['category']] ?? 'other';
                $progress[] = [
                    'category' => $reqCat,
                    'name' => $logData['item_name'],
                    'target_qty' => 0,
                    'purchased_qty' => $logData['total_qty'],
                    'spend_amount' => $logData['total_amount'],
                ];
            }
        }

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

        if (is_array($project->project_requirements)) {
            $fulfillment->target_plants_count = $targetPlants;
            $fulfillment->target_pots_count = $targetPots;
            $fulfillment->target_boxes_count = $targetBoxes;
        } else {
            if ($targetPlants > 0) {
                $fulfillment->target_plants_count = $targetPlants;
            }
            if ($targetPots > 0) {
                $fulfillment->target_pots_count = $targetPots;
            }
            if ($targetBoxes > 0) {
                $fulfillment->target_boxes_count = $targetBoxes;
            }
        }

        $fulfillment->requirements_progress = $progress;
        if (is_array($project->project_requirements) || $logs->isNotEmpty()) {
            $fulfillment->purchased_plants_count = $plantPurchased;
            $fulfillment->purchased_pots_count = $potPurchased;
            $fulfillment->purchased_boxes_count = $boxPurchased;
        } else {
            if ($plantPurchased > 0) {
                $fulfillment->purchased_plants_count = $plantPurchased;
            }
            if ($potPurchased > 0) {
                $fulfillment->purchased_pots_count = $potPurchased;
            }
            if ($boxPurchased > 0) {
                $fulfillment->purchased_boxes_count = $boxPurchased;
            }
        }
        $fulfillment->save();
    }
}
