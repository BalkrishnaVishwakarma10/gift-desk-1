<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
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

            foreach ($validated['requirements_progress'] as $idx => $reqProg) {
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

    public function logProcurement(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:plants,pots,boxes,branding'],
            'item_name' => ['required', 'string', 'max:255'],
            'quantity_added' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'amount_per_unit' => ['nullable', 'numeric', 'min:0'],
            'other_expenses' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $fulfillment = $project->getOrCreateFulfillment();

        // Record log entry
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

        // Retrieve and update the specific item in requirements_progress JSON array
        $progress = $fulfillment->requirements_progress;
        if (empty($progress)) {
            $progress = [];
            foreach ($project->requirements_list as $idx => $req) {
                $progress[$idx] = [
                    'category' => $req['category'] ?? '',
                    'name' => $req['name'] ?? '',
                    'purchased_qty' => 0,
                    'spend_amount' => 0.00,
                ];
            }
        }

        $found = false;
        foreach ($progress as $idx => &$item) {
            if (($item['name'] ?? '') === $validated['item_name']) {
                $item['purchased_qty'] = ($item['purchased_qty'] ?? 0) + $validated['quantity_added'];
                $item['spend_amount'] = ($item['spend_amount'] ?? 0.0) + (float) $validated['total_amount'];
                $found = true;
                break;
            }
        }

        if (! $found) {
            $reqCat = 'other';
            if ($validated['category'] === 'plants') {
                $reqCat = 'plants_name';
            } elseif ($validated['category'] === 'pots') {
                $reqCat = 'pot_type';
            } elseif ($validated['category'] === 'boxes') {
                $reqCat = 'master_box_type';
            } elseif ($validated['category'] === 'branding') {
                $reqCat = 'brandings';
            }

            $progress[] = [
                'category' => $reqCat,
                'name' => $validated['item_name'],
                'purchased_qty' => $validated['quantity_added'],
                'spend_amount' => (float) ($validated['total_amount'] ?? 0.00),
            ];
        }

        $fulfillment->requirements_progress = $progress;

        // Recalculate overall counts based on requirements_progress to keep them in sync
        $plantPurchased = 0;
        $potPurchased = 0;
        $boxPurchased = 0;

        foreach ($progress as $item) {
            $cat = $item['category'] ?? '';
            $pQty = max(0, (int) ($item['purchased_qty'] ?? 0));
            if ($cat === 'plants_name') {
                $plantPurchased += $pQty;
            } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
                $potPurchased = max($potPurchased, $pQty);
            } elseif (in_array($cat, ['master_box_type', 'sub_box_type'])) {
                $boxPurchased = max($boxPurchased, $pQty);
            }
        }

        $fulfillment->purchased_plants_count = $plantPurchased;
        $fulfillment->purchased_pots_count = $potPurchased;
        $fulfillment->purchased_boxes_count = $boxPurchased;
        $fulfillment->save();

        return redirect()->route('fulfillment.show', $project)
            ->with('status', "Procurement entry logged: +{$validated['quantity_added']} {$validated['item_name']}.");
    }
}
