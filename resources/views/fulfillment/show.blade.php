@extends('layouts.app')

@section('page_title', 'Project Fulfillment: ' . $project->name . ' (' . $project->code . ')')
@section('page_subtitle', 'Monitor and manage plant procurement, pot specs, box readiness, branding, and courier shipping')

@section('page_actions')
    <a class="btn" href="{{ route('fulfillment.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to List
    </a>
    <button type="button" class="btn btn-primary" onclick="openLogModal()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Log Procurement Batch
    </button>
@endsection

@push('head')
<style>
    .overview-card {
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
    }
    .overview-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        border-color: var(--color-brand-strong) !important;
    }
</style>
@endpush

@section('content')
<div style="display: flex; flex-direction: column; gap: 12px;">

    <!-- Main Update Form Wrap -->
    <form method="POST" action="{{ route('fulfillment.update', $project) }}">
        @csrf
        @method('PUT')

        <div style="display: flex; flex-direction: column; gap: 12px;">

            <!-- Overview Card: Fulfillment Status & Progress Summary -->
            @php
                $shippingSpend = (float) $project->orders()->sum('shipping_cost');
                $shippingOrdersCount = $project->orders()->where('shipping_cost', '>', 0)->count();

                $categorySpend = [
                    'plants' => [
                        'label' => 'Plants Procurement',
                        'icon' => '🌿',
                        'amount' => 0.0,
                        'count' => 0,
                    ],
                    'pots' => [
                        'label' => 'Pots Readiness',
                        'icon' => '🪴',
                        'amount' => 0.0,
                        'count' => 0,
                    ],
                    'boxes' => [
                        'label' => 'Boxes & Packaging',
                        'icon' => '📦',
                        'amount' => 0.0,
                        'count' => 0,
                    ],
                    'branding' => [
                        'label' => 'Brandings & Inserts',
                        'icon' => '🏷️',
                        'amount' => 0.0,
                        'count' => 0,
                    ],
                    'shipping' => [
                        'label' => 'Courier & Shipping',
                        'icon' => '🚚',
                        'amount' => $shippingSpend,
                        'count' => $shippingOrdersCount,
                    ],
                    'other' => [
                        'label' => 'Other Expenses',
                        'icon' => '📎',
                        'amount' => 0.0,
                        'count' => 0,
                    ],
                ];

                $loggedItemNames = [];
                foreach ($project->procurementLogs as $log) {
                    $cat = strtolower((string) $log->category);
                    $key = match(true) {
                        stripos($cat, 'plant') !== false => 'plants',
                        stripos($cat, 'pot') !== false => 'pots',
                        stripos($cat, 'box') !== false || stripos($cat, 'pack') !== false => 'boxes',
                        stripos($cat, 'brand') !== false => 'branding',
                        default => 'other',
                    };
                    $categorySpend[$key]['amount'] += (float) $log->total_amount;
                    $categorySpend[$key]['count'] += 1;
                    $logName = strtolower(trim((string) $log->item_name));
                    $loggedItemNames[] = $logName;
                    $loggedItemNames[] = strtolower(trim(preg_replace('/\s*\([^)]*\)$/', '', $logName)));
                }

                // Also include any direct requirement spend that was not logged as a batch
                foreach ($project->requirements_list as $reqItem) {
                    $reqNameKey = strtolower(trim((string) ($reqItem['name'] ?? '')));
                    $reqBaseKey = strtolower(trim(preg_replace('/\s*\([^)]*\)$/', '', $reqNameKey)));
                    $directAmt = (float) ($reqItem['total_amount'] ?? 0);
                    if ($directAmt > 0 && ! in_array($reqNameKey, $loggedItemNames, true) && ! in_array($reqBaseKey, $loggedItemNames, true)) {
                        $cat = strtolower((string) ($reqItem['category'] ?? 'other'));
                        $key = match(true) {
                            stripos($cat, 'plant') !== false => 'plants',
                            stripos($cat, 'pot') !== false => 'pots',
                            stripos($cat, 'box') !== false || stripos($cat, 'pack') !== false => 'boxes',
                            stripos($cat, 'brand') !== false => 'branding',
                            default => 'other',
                        };
                        $categorySpend[$key]['amount'] += $directAmt;
                        $categorySpend[$key]['count'] += 1;
                    }
                }

                $totalSpend = array_sum(array_column($categorySpend, 'amount'));
                $projectValue = (float) ($project->project_value ?? 0);
                $spendPercent = $projectValue > 0 ? (int) min(100, round(($totalSpend / $projectValue) * 100)) : 0;
                $remainingBudget = max(0, $projectValue - $totalSpend);
                $isOverBudget = $totalSpend > $projectValue && $projectValue > 0;
            @endphp
            <div class="card" style="padding: 12px 16px; border-radius: 10px; border: 1.5px solid var(--color-border); background: var(--color-surface);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase;">Project Fulfillment Status</div>
                        <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 1px;">Client: <strong style="color: var(--color-text);">{{ $project->client_name ?: 'N/A' }}</strong> &bull; Total Orders: <strong style="color: var(--color-text);">{{ $totalOrders }}</strong></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0; white-space: nowrap;">
                        <label style="font-size: 0.78rem; font-weight: 600; color: var(--color-text); white-space: nowrap; margin: 0; line-height: 1;">Current Stage:</label>
                        <select name="fulfillment_status" style="height: 30px; width: 145px; padding: 0 20px 0 8px; border: 1px solid var(--color-border); border-radius: 5px; font-size: 0.78rem; font-weight: 600; background: var(--color-surface); color: var(--color-text);">
                            <option value="planning" {{ $fulfillment->fulfillment_status === 'planning' ? 'selected' : '' }}>Planning</option>
                            <option value="in_procurement" {{ $fulfillment->fulfillment_status === 'in_procurement' ? 'selected' : '' }}>In Procurement</option>
                            <option value="ready_for_dispatch" {{ $fulfillment->fulfillment_status === 'ready_for_dispatch' ? 'selected' : '' }}>Ready For Dispatch</option>
                            <option value="partially_shipped" {{ $fulfillment->fulfillment_status === 'partially_shipped' ? 'selected' : '' }}>Partially Shipped</option>
                            <option value="completed" {{ $fulfillment->fulfillment_status === 'completed' ? 'selected' : '' }}>Completed</option>
                        </select>

                        <button type="submit" class="btn btn-primary" style="height: 30px; padding: 0 12px; font-weight: 600; font-size: 0.80rem; white-space: nowrap;">Save</button>
                    </div>
                </div>

                <!-- Progress Meters Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; border-top: 1px solid var(--color-border); padding-top: 20px;">
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">
                            <span>Plants Procurement</span>
                            <span style="color: var(--color-brand-strong);">{{ $fulfillment->plants_progress_percent }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $fulfillment->plants_progress_percent }}%; background: var(--color-brand-strong); height: 100%;"></div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 4px;">{{ $fulfillment->purchased_plants_count }} / {{ $fulfillment->target_plants_count }} plants</div>
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">
                            <span>Pots Readiness</span>
                            <span style="color: #3b82f6;">{{ $fulfillment->pots_progress_percent }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $fulfillment->pots_progress_percent }}%; background: #3b82f6; height: 100%;"></div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 4px;">{{ $fulfillment->purchased_pots_count }} / {{ $fulfillment->target_pots_count }} pots</div>
                    </div>

                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">
                            <span>Boxes Readiness</span>
                            <span style="color: #f59e0b;">{{ $fulfillment->boxes_progress_percent }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $fulfillment->boxes_progress_percent }}%; background: #f59e0b; height: 100%;"></div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 4px;">{{ $fulfillment->purchased_boxes_count }} / {{ $fulfillment->target_boxes_count }} boxes</div>
                    </div>

                    <div>
                        @php
                            $shippedCount = $booked + $manifested + $inTransit + $delivered;
                            $dispatchPct = $totalOrders > 0 ? (int) round(($shippedCount / $totalOrders) * 100) : 0;
                        @endphp
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">
                            <span>Courier Dispatch</span>
                            <span style="color: #10b981;">{{ $dispatchPct }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $dispatchPct }}%; background: #10b981; height: 100%;"></div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 4px;">{{ $shippedCount }} / {{ $totalOrders }} orders</div>
                    </div>

                    <div onclick="openSpendBreakdownModal()" style="cursor: pointer; padding: 6px 10px; margin: -6px -10px; border-radius: 8px; transition: all 150ms ease; border: 1px solid transparent;" onmouseover="this.style.background='var(--color-background-soft, #f8fafc)'; this.style.borderColor='var(--color-border)';" onmouseout="this.style.background='transparent'; this.style.borderColor='transparent';" title="Click to view category-wise spend breakdown">
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px; align-items: center;">
                            <span style="display: inline-flex; align-items: center; gap: 5px; color: var(--color-text);">
                                <span>Total Spend Amount</span>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            </span>
                            <span style="color: #6366f1; font-weight: 700;">{{ $spendPercent }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $spendPercent }}%; background: #6366f1; height: 100%;"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.76rem; margin-top: 5px;">
                            <span style="color: var(--color-text-muted);">₹{{ number_format($totalSpend, 2) }} / ₹{{ number_format($projectValue, 2) }} budget</span>
                            <span style="font-size: 0.70rem; font-weight: 700; color: #6366f1; background: rgba(99, 102, 241, 0.08); padding: 1px 6px; border-radius: 4px; border: 1px solid rgba(99, 102, 241, 0.25); display: inline-flex; align-items: center; gap: 3px;">
                                Breakdown ↗
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Project Requirements & Procurement Progress Table -->
            <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; flex-wrap: wrap; gap: 10px;">
                    <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        Project Requirements &amp; Procurement Progress
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="openAddReqModal()" style="height: 30px; padding: 0 12px; font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; border: 1px solid var(--color-border); background: var(--color-surface);">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add Requirement
                    </button>
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 20px;">
                    Monitor and update procurement readiness, target quantities, and progress for all project requirements.
                </div>

                @php
                    $reqsList = $project->requirements_list;
                    $savedProgress = $fulfillment->requirements_progress ?? [];

                    $categoryMeta = [
                        'plants_name'     => ['label' => 'Plants name', 'badgeClass' => 'badge-success'],
                        'master_box_type' => ['label' => 'Master box type', 'badgeClass' => 'badge-info'],
                        'sub_box_type'    => ['label' => 'Sub box type', 'badgeClass' => 'badge-info'],
                        'pot_size'        => ['label' => 'Pot size', 'badgeClass' => 'badge-secondary'],
                        'pot_type'        => ['label' => 'Pot type', 'badgeClass' => 'badge-secondary'],
                        'brandings'       => ['label' => 'Brandings', 'badgeClass' => 'badge-warning'],
                        'box_pack_size'   => ['label' => 'Box pack size', 'badgeClass' => 'badge-primary'],
                        'other'           => ['label' => 'Other', 'badgeClass' => 'badge-primary'],
                    ];
                @endphp

                @if(count($reqsList) > 0)
                    <div style="border: 1px solid var(--color-border); border-radius: 8px; overflow: hidden; background: var(--color-surface);" class="table-wrap">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.84rem;">
                            <thead>
                                <tr>
                                    <th style="width: 13%; font-size: 0.75rem;">REQUIREMENTS</th>
                                    <th style="width: 19%; font-size: 0.75rem;">SPECIFICATION</th>
                                    <th style="width: 8%; font-size: 0.75rem;">SIZE</th>
                                    <th style="width: 11%; font-size: 0.75rem;">TARGET</th>
                                    <th style="width: 12%; font-size: 0.75rem;">PROCURED QTY</th>
                                    <th style="width: 11%; font-size: 0.75rem;">SPEND</th>
                                    <th style="width: 17%; font-size: 0.75rem;">PROGRESS</th>
                                    <th style="width: 9%; font-size: 0.75rem; text-align: center;">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reqsList as $idx => $req)
                                    @php
                                        $catKey = $req['category'] ?? 'other';
                                        $meta = $categoryMeta[$catKey] ?? ['label' => $catKey, 'badgeClass' => 'badge-secondary'];
                                        
                                        $targetQty = max(1, (int) ($req['quantity'] ?? 1));
                                        if ($targetQty === 0 || $catKey === 'box_pack_size') {
                                            $targetQty = max(1, (int) ($req['quantity'] ?? 1));
                                        }

                                        $savedItem = $savedProgress[$idx] ?? null;
                                        if ($savedItem !== null && isset($savedItem['purchased_qty'])) {
                                            $purchasedQty = (int) $savedItem['purchased_qty'];
                                        } else {
                                            if ($catKey === 'plants_name') {
                                                $purchasedQty = $fulfillment->purchased_plants_count;
                                            } elseif (in_array($catKey, ['pot_type', 'pot_size'])) {
                                                $purchasedQty = $fulfillment->purchased_pots_count;
                                            } elseif (in_array($catKey, ['master_box_type', 'sub_box_type', 'box_pack_size'])) {
                                                $purchasedQty = $fulfillment->purchased_boxes_count;
                                            } else {
                                                $purchasedQty = 0;
                                            }
                                        }

                                        $spendAmount = (float) ($savedItem['spend_amount'] ?? 0.00);

                                        $progressPct = (int) min(100, round(($purchasedQty / $targetQty) * 100));

                                        $barColor = '#3b82f6';
                                        if ($progressPct >= 100) {
                                            $barColor = '#10b981';
                                        } elseif ($progressPct > 0) {
                                            $barColor = '#0284c7';
                                        } else {
                                            $barColor = '#94a3b8';
                                        }

                                        // Parse specification and size from the requirement name
                                        $specName = $req['name'] ?? '';
                                        $sizeVal = '—';
                                        if (preg_match('/^(.*?)\s*\(Size:\s*([^)]+)\)$/i', $specName, $matches)) {
                                            $specName = trim($matches[1]);
                                            $sizeVal = trim($matches[2]);
                                        } elseif (preg_match('/^(.*?)\s*\(([^)]+)\)$/i', $specName, $matches)) {
                                            $specName = trim($matches[1]);
                                            $sizeVal = trim($matches[2]);
                                        }

                                        $reqUnitRate = (float) ($req['amount_per_unit'] ?? 0.00);
                                        if ($reqUnitRate <= 0 && $purchasedQty > 0 && $spendAmount > 0) {
                                            $reqUnitRate = round($spendAmount / $purchasedQty, 2);
                                        }
                                        $reqTotalSpend = (float) ($req['total_amount'] ?? $spendAmount);
                                    @endphp

                                    <tr>
                                        <td>
                                            <span class="badge {{ $meta['badgeClass'] }}">
                                                {{ $meta['label'] }}
                                            </span>
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][category]" value="{{ $catKey }}">
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][name]" value="{{ $req['name'] }}">
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][target_qty]" value="{{ $targetQty }}">
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][spend_amount]" value="{{ $spendAmount }}">
                                        </td>

                                        <td style="font-weight: 600; color: var(--color-text); font-size: 0.84rem;">
                                            {{ $specName }}
                                        </td>

                                        <td style="color: var(--color-text-muted); font-size: 0.78rem;">
                                            {{ $sizeVal }}
                                        </td>

                                        <td style="color: var(--color-text); font-size: 0.84rem;">
                                            <strong>{{ $targetQty }}</strong>
                                            <span class="muted" style="font-size: 0.74rem;">{{ $catKey === 'plants_name' ? 'plants' : ($catKey === 'box_pack_size' ? 'per box' : 'units') }}</span>
                                        </td>

                                        <td>
                                            <input type="number" name="requirements_progress[{{ $idx }}][purchased_qty]" value="{{ $purchasedQty }}" min="0" style="width: 80px; height: 24px; padding: 2px 6px; border: 1px solid var(--color-border); border-radius: 4px; font-size: 0.84rem; font-weight: 600; background: var(--color-surface); color: var(--color-text); box-sizing: border-box;">
                                        </td>

                                        <td style="font-weight: 600; color: var(--color-text); font-size: 0.84rem; font-family:'IBM Plex Mono',monospace;">
                                            ₹{{ number_format($spendAmount, 2) }}
                                        </td>

                                        <td>
                                            <div style="display: flex; flex-direction: column; gap: 2px;">
                                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.76rem; font-weight: 700;">
                                                    <span class="muted" style="font-size: 0.74rem;">{{ $meta['label'] }}</span>
                                                    <span style="color: {{ $barColor }};">{{ $progressPct }}%</span>
                                                </div>

                                                <div style="background: #e2e8f0; height: 5px; border-radius: 3px; overflow: hidden; width: 100%;">
                                                    <div style="width: {{ $progressPct }}%; background: {{ $barColor }}; height: 100%; border-radius: 3px; transition: width 0.3s ease;"></div>
                                                </div>

                                                <div class="muted" style="font-size: 0.72rem;">
                                                    {{ $purchasedQty }} / {{ $targetQty }} {{ $catKey === 'plants_name' ? 'plants' : ($catKey === 'master_box_type' || $catKey === 'sub_box_type' ? 'boxes' : ($catKey === 'pot_size' || $catKey === 'pot_type' ? 'pots' : 'units')) }}
                                                </div>
                                            </div>
                                        </td>

                                        <td style="text-align: center; white-space: nowrap;">
                                            <div style="display: inline-flex; align-items: center; gap: 4px;">
                                                <button type="button" class="btn" title="Update Procurement Progress" style="height: 28px; width: 28px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--color-border); background: var(--color-surface); border-radius: 4px; color: var(--color-text); cursor: pointer;"
                                                    onclick="openEditReqModal({{ $idx }}, '{{ addslashes($catKey) }}', '{{ addslashes($req['name'] ?? '') }}', {{ $targetQty }}, {{ $purchasedQty }}, {{ $reqUnitRate }}, {{ $reqTotalSpend }}, '{{ route('fulfillment.requirements.update', [$project, $idx]) }}', '{{ addslashes($meta['label'] ?? $catKey) }}', '{{ addslashes($catKey === 'plants_name' ? 'plants' : ($catKey === 'box_pack_size' ? 'per box' : 'units')) }}')">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                </button>
                                                <button type="button" class="btn" title="Reset Requirement (Procured Qty & Spend to 0)" style="height: 28px; width: 28px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(245, 158, 11, 0.4); background: rgba(245, 158, 11, 0.08); color: #d97706; border-radius: 4px; cursor: pointer;"
                                                    onclick="confirmResetRequirement('{{ route('fulfillment.requirements.reset', [$project, $idx]) }}', '{{ addslashes($req['name'] ?? 'Requirement') }}')">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="padding: 24px; text-align: center; color: var(--color-text-muted); font-size: 0.88rem;">
                        No requirements configured for this project. Click "+ Add Requirement" above to add plant names, pots, boxes, or branding requirements.
                    </div>
                @endif
            </div>



            <!-- Card 4: Courier & Shipping Progress Breakdown -->
            <div class="card" style="padding: 20px 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2" ry="2"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    Courier &amp; Dispatch Overview
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 16px;">Shipping status breakdown across all project orders. Click any status to view orders.</div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(105px, 1fr)); gap: 10px;">
                    <div id="overview-card-all" class="overview-card" onclick="filterOrders('all')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Total Orders</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $totalOrders }}</div>
                    </div>

                    <div id="overview-card-unbooked" class="overview-card" onclick="filterOrders('unbooked')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Unbooked</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #64748b; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $unbooked }}</div>
                    </div>

                    <div id="overview-card-booked" class="overview-card" onclick="filterOrders('booked')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Booked</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #f59e0b; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $booked }}</div>
                    </div>

                    <div id="overview-card-manifested" class="overview-card" onclick="filterOrders('manifested')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Manifested</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #3b82f6; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $manifested }}</div>
                    </div>

                    <div id="overview-card-in_transit" class="overview-card" onclick="filterOrders('in_transit')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">In Transit</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #6366f1; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $inTransit }}</div>
                    </div>

                    <div id="overview-card-ofd" class="overview-card" onclick="filterOrders('ofd')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">OFD</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #0d9488; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $ofd }}</div>
                    </div>

                    <div id="overview-card-ndr" class="overview-card" onclick="filterOrders('ndr')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">NDR</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #ea580c; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $ndr }}</div>
                    </div>

                    <div id="overview-card-delivered" class="overview-card" onclick="filterOrders('delivered')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Delivered</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #10b981; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $delivered }}</div>
                    </div>

                    <div id="overview-card-rto" class="overview-card" onclick="filterOrders('rto')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">RTO</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #9333ea; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $rto }}</div>
                    </div>

                    <div id="overview-card-cancelled" class="overview-card" onclick="filterOrders('cancelled')" style="padding: 12px 6px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center; cursor: pointer; transition: all 0.2s;">
                        <div style="font-size: 0.70rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.02em;">Cancelled</div>
                        <div style="font-size: 1.35rem; font-weight: 800; color: #ef4444; margin-top: 4px; font-family: 'IBM Plex Mono', monospace;">{{ $cancelled }}</div>
                    </div>
                </div>
            </div>

    </form>

    <!-- Modal: Related Orders List -->
    <div id="orders-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeOrdersModal()">
        <div class="card" style="width: 90%; max-width: 950px; max-height: 85vh; overflow-y: auto; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 10px;">
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Project Orders: <span id="orders-filter-label" style="color: var(--color-brand-strong);">All</span>
                </h3>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted); background: var(--color-surface-alt); padding: 4px 10px; border-radius: 20px;">
                        Showing <span id="filtered-orders-count">{{ $project->orders->count() }}</span> of {{ $project->orders->count() }}
                    </span>
                    <button type="button" onclick="closeOrdersModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--color-text-muted); line-height: 1;">&times;</button>
                </div>
            </div>

            <div style="border: 1.5px solid var(--color-border); border-radius: 10px; overflow: hidden; background: var(--color-background); margin-bottom: 16px;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.84rem;">
                    <thead>
                        <tr style="background: var(--color-surface-alt); border-bottom: 1px solid var(--color-border);">
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">ORDER ID</th>
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">CUSTOMER</th>
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">CITY &amp; STATE</th>
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">COURIER / AWB</th>
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">SHIPMENT STATUS</th>
                            <th style="padding: 6px 10px; font-weight: 700; font-size: 0.75rem; text-transform: uppercase; color: var(--color-text-muted);">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody id="project-orders-tbody">
                        @forelse($project->orders as $order)
                            @php
                                $rawStatus = strtolower(trim((string) ($order->shipment_status ?? 'not_booked')));
                                
                                if (in_array($rawStatus, ['not_booked', 'ready_for_packing', 'pending', ''], true) || empty($rawStatus)) {
                                    $filterGroup = 'unbooked';
                                    $statusClass = 'badge-secondary';
                                    $statusLabel = 'Unbooked';
                                } elseif (in_array($rawStatus, ['booked', 'manifest_pending'], true)) {
                                    $filterGroup = 'booked';
                                    $statusClass = 'badge-warning';
                                    $statusLabel = 'Booked';
                                } elseif ($rawStatus === 'manifested') {
                                    $filterGroup = 'manifested';
                                    $statusClass = 'badge-info';
                                    $statusLabel = 'Manifested';
                                } elseif ($rawStatus === 'in_transit') {
                                    $filterGroup = 'in_transit';
                                    $statusClass = 'badge-brand';
                                    $statusLabel = 'In Transit';
                                } elseif (in_array($rawStatus, ['ofd', 'out_for_delivery'], true)) {
                                    $filterGroup = 'ofd';
                                    $statusClass = 'badge-success';
                                    $statusLabel = 'Out for Delivery';
                                } elseif (in_array($rawStatus, ['ndr', 'undelivered', 'delivery_attempted'], true)) {
                                    $filterGroup = 'ndr';
                                    $statusClass = 'badge-warning';
                                    $statusLabel = 'NDR / Issue';
                                } elseif ($rawStatus === 'delivered') {
                                    $filterGroup = 'delivered';
                                    $statusClass = 'badge-success';
                                    $statusLabel = 'Delivered';
                                } elseif (in_array($rawStatus, ['rto', 'returned'], true)) {
                                    $filterGroup = 'rto';
                                    $statusClass = 'badge-danger';
                                    $statusLabel = 'RTO';
                                } elseif (in_array($rawStatus, ['cancelled', 'canceled'], true)) {
                                    $filterGroup = 'cancelled';
                                    $statusClass = 'badge-danger';
                                    $statusLabel = 'Cancelled';
                                } else {
                                    $filterGroup = 'unbooked';
                                    $statusClass = 'badge-secondary';
                                    $statusLabel = ucfirst($rawStatus);
                                }
                            @endphp
                            <tr class="project-order-row" data-status-group="{{ $filterGroup }}" style="border-bottom: 1px solid var(--color-border); background: var(--color-surface);">
                                <td style="padding: 5px 10px; vertical-align: middle; font-weight: 600;">
                                    <a href="{{ route('orders.index') }}?search={{ $order->order_number }}" style="color: var(--color-brand-strong); text-decoration: underline;" target="_blank">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td style="padding: 5px 10px; vertical-align: middle; color: var(--color-text);">
                                    {{ $order->customer_name }}
                                </td>
                                <td style="padding: 5px 10px; vertical-align: middle; color: var(--color-text-muted);">
                                    {{ $order->city_and_pincode }}
                                </td>
                                <td style="padding: 5px 10px; vertical-align: middle; color: var(--color-text);">
                                    @if($order->awb_number)
                                        <div style="font-weight: 600;">{{ $order->courier_name }}</div>
                                        <div style="font-family: monospace; font-size: 0.76rem; color: var(--color-text-muted);">{{ $order->awb_number }}</div>
                                    @else
                                        <span style="color: var(--color-text-muted); font-style: italic;">Not assigned</span>
                                    @endif
                                </td>
                                <td style="padding: 5px 10px; vertical-align: middle;">
                                    <span class="badge {{ $statusClass }}" style="font-size: 0.72rem; padding: 2px 6px; border-radius: 4px; font-weight: 600;">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td style="padding: 5px 10px; vertical-align: middle; font-weight: 600; color: var(--color-text);">
                                    ₹{{ number_format($order->amount, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                               <td colspan="6" style="padding: 20px; text-align: center; color: var(--color-text-muted); font-style: italic;">
                                   No orders associated with this project yet.
                               </td>
                           </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button type="button" class="btn" onclick="closeOrdersModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border); font-weight: 600;">Close</button>
            </div>
        </div>
    </div>

    <!-- Card 5: Procurement Activity Timeline -->
    <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px;">
            <div>
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    Procurement Activity Log
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 2px;">
                    Complete history of logged plant, pot, packaging, and branding purchase batches.
                </div>
            </div>

            <button type="button" class="btn btn-primary" onclick="openLogModal()" style="height: 32px; padding: 0 14px; font-size: 0.80rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Log Procurement Batch
            </button>
        </div>

        <div style="display: flex; flex-direction: column; gap: 10px;">
            @forelse($project->procurementLogs->sortByDesc('created_at') as $log)
                @php
                    $cat = strtolower((string)$log->category);
                    $catMeta = match($cat) {
                        'plants'   => ['label' => 'Plants', 'badge' => 'badge-success', 'icon' => '🌿'],
                        'pots'     => ['label' => 'Pots', 'badge' => 'badge-secondary', 'icon' => '🪴'],
                        'boxes'    => ['label' => 'Boxes', 'badge' => 'badge-info', 'icon' => '📦'],
                        'branding' => ['label' => 'Branding', 'badge' => 'badge-warning', 'icon' => '🏷️'],
                        default    => ['label' => ucfirst($cat), 'badge' => 'badge-primary', 'icon' => '📎'],
                    };
                @endphp
                <div style="padding: 14px 16px; border: 1.5px solid var(--color-border); border-radius: 8px; background: var(--color-background); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; flex-direction: column; gap: 5px; flex: 1; min-width: 260px;">
                        <div style="font-size: 0.92rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span class="badge {{ $catMeta['badge'] }}" style="font-size: 0.72rem; text-transform: uppercase; display: inline-flex; align-items: center; gap: 4px;">
                                <span>{{ $catMeta['icon'] }}</span>
                                <span>{{ $catMeta['label'] }}</span>
                            </span>
                            <span>+{{ $log->quantity_added }} {{ $log->item_name }}</span>
                            @if($log->total_amount > 0)
                                <span style="font-size: 0.82rem; font-weight: 700; color: var(--color-brand-strong); font-family: 'IBM Plex Mono', monospace; background: var(--color-surface); border: 1px solid var(--color-border); padding: 1px 7px; border-radius: 4px;">
                                    ₹{{ number_format($log->total_amount, 2) }}
                                </span>
                            @endif
                        </div>

                        <div style="display: flex; gap: 14px; font-size: 0.78rem; color: var(--color-text-muted); flex-wrap: wrap; align-items: center;">
                            @if($log->amount_per_unit > 0)
                                <span>Rate: <strong style="color: var(--color-text); font-family: 'IBM Plex Mono', monospace;">₹{{ number_format($log->amount_per_unit, 2) }}</strong>/unit</span>
                            @endif
                            @if($log->other_expenses > 0)
                                <span>Other Exp: <strong style="color: var(--color-text); font-family: 'IBM Plex Mono', monospace;">₹{{ number_format($log->other_expenses, 2) }}</strong></span>
                            @endif
                            @if($log->notes)
                                <span style="font-style: italic; color: var(--color-text);">“{{ $log->notes }}”</span>
                            @endif
                        </div>
                    </div>

                    <div style="font-size: 0.76rem; color: var(--color-text-muted); text-align: right; line-height: 1.35; flex-shrink: 0; display: flex; align-items: center; gap: 12px;">
                        <div>
                            Logged by <strong style="color: var(--color-text);">{{ $log->user->name ?? 'User' }}</strong><br>
                            <span>{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '—' }}</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 5px;">
                            <button type="button" class="btn" title="Edit Procurement Batch" style="height: 28px; width: 28px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--color-border); background: var(--color-surface); border-radius: 4px; color: var(--color-text); cursor: pointer;"
                                onclick="openEditLogModal({{ $log->id }}, '{{ addslashes($log->category) }}', '{{ addslashes($log->item_name) }}', {{ $log->quantity_added }}, {{ (float) $log->amount_per_unit }}, {{ (float) $log->other_expenses }}, {{ (float) $log->total_amount }}, '{{ addslashes($log->notes ?? '') }}', '{{ route('fulfillment.update-log', [$project, $log]) }}')">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            <button type="button" class="btn" title="Delete Log Entry" style="height: 28px; width: 28px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border: 1px solid rgba(239, 68, 68, 0.35); background: rgba(239, 68, 68, 0.08); color: #ef4444; border-radius: 4px; cursor: pointer;"
                                onclick="confirmDeleteLog('{{ route('fulfillment.delete-log', [$project, $log]) }}', '{{ addslashes($log->item_name) }}', {{ $log->quantity_added }})">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div style="padding: 28px; text-align: center; color: var(--color-text-muted); font-size: 0.88rem; border: 1.5px dashed var(--color-border); border-radius: 8px;">
                    No procurement batches logged yet. Click "Log Procurement Batch" above to record purchase entries.
                </div>
            @endforelse
        </div>
    </div>

</div>

@php
    $requirementsByCategory = [
        'plants' => [],
        'pots' => [],
        'boxes' => [],
        'branding' => [],
        'other' => [],
    ];

    foreach ($project->requirements_list as $r) {
        $cat = $r['category'] ?? 'other';
        $qty = (int) ($r['quantity'] ?? 0);
        $name = $r['name'] ?? '';

        if ($cat === 'plants_name') {
            $requirementsByCategory['plants'][] = [
                'name' => $name,
                'quantity' => $qty,
                'unit' => 'plants',
                'label' => "{$name} (Target: {$qty} plants)",
            ];
        } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
            $requirementsByCategory['pots'][] = [
                'name' => $name,
                'quantity' => $qty,
                'unit' => 'pots',
                'label' => "{$name} (Target: {$qty} pots)",
            ];
        } elseif (in_array($cat, ['master_box_type', 'sub_box_type', 'box_pack_size'])) {
            $requirementsByCategory['boxes'][] = [
                'name' => $name,
                'quantity' => $qty,
                'unit' => 'boxes',
                'label' => "{$name} (Target: {$qty} boxes)",
            ];
        } elseif ($cat === 'brandings') {
            $requirementsByCategory['branding'][] = [
                'name' => $name,
                'quantity' => $qty,
                'unit' => 'units',
                'label' => "{$name} (Target: {$qty} units)",
            ];
        } else {
            $requirementsByCategory['other'][] = [
                'name' => $name,
                'quantity' => $qty,
                'unit' => 'units',
                'label' => "{$name} (Target: {$qty} units)",
            ];
        }
    }
@endphp

<!-- Modal: Log Procurement Batch -->
<div id="log-procurement-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(2px); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeLogModal()">
    <div class="card" style="width: 92%; max-width: 540px; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 12px 30px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Log Procurement Batch
            </h3>
            <button type="button" onclick="closeLogModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--color-text-muted); line-height: 1;">&times;</button>
        </div>

        <form method="POST" action="{{ route('fulfillment.log-procurement', $project) }}">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 14px;">
                
                <!-- Category Select -->
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Category *</span>
                    <select name="category" id="log_category_select" onchange="onLogCategoryChange(this.value)" required style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <option value="plants">🌿 Plants Procurement</option>
                        <option value="pots">🪴 Pots Procurement</option>
                        <option value="boxes">📦 Boxes &amp; Packaging</option>
                        <option value="branding">🏷️ Branding Items</option>
                        <option value="other">📎 Other / Miscellaneous</option>
                    </select>
                </label>

                <!-- Project Item Selection (Filtered strictly by selected category) -->
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Project Item / Variety *</span>
                    <select id="log_item_name_select" name="item_name" onchange="onLogItemSelect(this.value)" required style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <!-- Dynamically filled by populateLogItemsForCategory() -->
                    </select>

                    <input type="text" id="log_custom_item_input" placeholder="Type custom item name..." style="display: none; margin-top: 6px; padding: 9px 12px; border: 1.5px solid var(--color-brand-strong); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                </label>

                <!-- Quantity -->
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Quantity Added *</span>
                    <input type="number" name="quantity_added" id="log_quantity_added" required min="1" placeholder="e.g. 100" oninput="calculateLogModalTotal('log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                </label>

                <!-- Unit Amount & Other Expenses -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Amount Per Unit (₹)</span>
                        <input type="number" name="amount_per_unit" id="log_amount_per_unit" step="0.01" min="0" placeholder="e.g. 15.00" oninput="calculateLogModalTotal('log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Other Expenses (₹)</span>
                        <input type="number" name="other_expenses" id="log_other_expenses" step="0.01" min="0" placeholder="e.g. 500.00" oninput="calculateLogModalTotal('log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>

                <!-- Total Amount -->
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Total Amount (₹) *</span>
                    <input type="number" name="total_amount" id="log_total_amount" required step="0.01" min="0" placeholder="Auto-calculated or enter total" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                </label>

                <!-- Notes -->
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Notes / Batch Details</span>
                    <textarea name="notes" rows="2" placeholder="Supplier name, invoice number, notes..." style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); resize: vertical;"></textarea>
                </label>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="btn" onclick="closeLogModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border);">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 8px 20px; font-weight: 600;">Log Batch</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Project Requirement -->
<div id="add-requirement-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(2px); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeAddReqModal()">
    <div class="card" style="width: 92%; max-width: 520px; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 12px 30px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Project Requirement
            </h3>
            <button type="button" onclick="closeAddReqModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--color-text-muted); line-height: 1;">&times;</button>
        </div>

        <form method="POST" action="{{ route('fulfillment.requirements.store', $project) }}">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 14px;">
                
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Requirement Category *</span>
                    <select name="category" id="add_req_category" required style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <option value="plants_name">🌿 Plants Name</option>
                        <option value="pot_type">🪴 Pot Type</option>
                        <option value="pot_size">🪴 Pot Size</option>
                        <option value="master_box_type">📦 Master Box Type</option>
                        <option value="sub_box_type">📦 Sub Box Type</option>
                        <option value="box_pack_size">📦 Box Pack Size</option>
                        <option value="brandings">🏷️ Brandings</option>
                        <option value="other" selected>📎 Other / Miscellaneous</option>
                    </select>
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Specification / Item Name *</span>
                    <input type="text" name="name" id="add_req_name" required placeholder="e.g. Jade Plant (Small), Ribbon, Care Manual..." style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                </label>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Required Quantity (Target) *</span>
                        <input type="number" name="quantity" id="add_req_quantity" required min="1" value="1" placeholder="e.g. 100" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Procured Quantity</span>
                        <input type="number" name="purchased_qty" id="add_req_purchased_qty" min="0" value="0" placeholder="e.g. 0" oninput="calculateReqModalTotal('add')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 600;">
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Amount Per Unit (₹)</span>
                        <input type="number" name="amount_per_unit" id="add_req_amount_per_unit" step="0.01" min="0" placeholder="e.g. 15.00" oninput="calculateReqModalTotal('add')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Total Amount (₹)</span>
                        <input type="number" name="total_amount" id="add_req_total_amount" step="0.01" min="0" placeholder="Procured Qty × Unit Price" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="btn" onclick="closeAddReqModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border);">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 8px 20px; font-weight: 600;">Add Requirement</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Update Procurement Details for Requirement -->
<div id="edit-requirement-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(2px); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeEditReqModal()">
    <div class="card" style="width: 92%; max-width: 520px; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 12px 30px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Update Procurement Details
                </h3>
                <div style="font-size: 0.78rem; color: var(--color-text-muted); margin-top: 2px;">Update procured quantities and expense rates for this requirement.</div>
            </div>
            <button type="button" onclick="closeEditReqModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--color-text-muted); line-height: 1;">&times;</button>
        </div>

        <form id="edit_requirement_form" method="POST" action="">
            @csrf
            @method('PUT')

            <!-- Hidden values preserving master project requirement definition -->
            <input type="hidden" name="category" id="edit_req_category">
            <input type="hidden" name="name" id="edit_req_name">
            <input type="hidden" name="quantity" id="edit_req_quantity">

            <div style="display: flex; flex-direction: column; gap: 14px;">
                
                <!-- Read-Only Requirement Summary Box -->
                <div style="padding: 12px 14px; background: var(--color-background); border: 1px solid var(--color-border); border-radius: 8px; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span id="edit_req_category_badge" class="badge badge-secondary" style="font-size: 0.75rem; text-transform: capitalize;">Category</span>
                        <span style="font-size: 0.75rem; color: var(--color-text-muted); display: inline-flex; align-items: center; gap: 4px;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            Fixed Requirement
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 10px;">
                        <div>
                            <div style="font-size: 0.72rem; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase;">Specification / Item</div>
                            <div id="edit_req_name_display" style="font-size: 1rem; font-weight: 700; color: var(--color-text); margin-top: 2px;">—</div>
                        </div>
                        <div style="text-align: right; flex-shrink: 0;">
                            <div style="font-size: 0.72rem; color: var(--color-text-muted); font-weight: 600; text-transform: uppercase;">Required Target</div>
                            <div id="edit_req_target_display" style="font-size: 1rem; font-weight: 700; color: var(--color-text); font-family: 'IBM Plex Mono', monospace; margin-top: 2px;">0</div>
                        </div>
                    </div>
                </div>

                <!-- Editable Procurement Inputs -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text);">Procured Quantity *</span>
                        <input type="number" name="purchased_qty" id="edit_req_purchased_qty" min="0" placeholder="e.g. 100" oninput="calculateReqModalTotal('edit')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-surface); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text);">Amount Per Unit (₹)</span>
                        <input type="number" name="amount_per_unit" id="edit_req_amount_per_unit" step="0.01" min="0" placeholder="e.g. 15.00" oninput="calculateReqModalTotal('edit')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-surface); color: var(--color-text); font-weight: 600; font-family: 'IBM Plex Mono', monospace;">
                    </label>
                </div>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text);">Total Spend Amount (₹)</span>
                    <input type="number" name="total_amount" id="edit_req_total_amount" step="0.01" min="0" placeholder="Auto-calculated (Procured Qty × Unit Price)" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-surface); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                    <span style="font-size: 0.72rem; color: var(--color-text-muted);">Auto-calculated from Procured Qty × Unit Price, or override manually if needed.</span>
                </label>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="btn" onclick="closeEditReqModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border);">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 8px 20px; font-weight: 600;">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Procurement Batch Log -->
<div id="edit-log-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(2px); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeEditLogModal()">
    <div class="card" style="width: 92%; max-width: 520px; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 12px 30px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 12px;">
            <div>
                <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Edit Procurement Batch
                </h3>
                <div style="font-size: 0.78rem; color: var(--color-text-muted); margin-top: 2px;">Update this logged procurement batch details.</div>
            </div>
            <button type="button" onclick="closeEditLogModal()" style="background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--color-text-muted); line-height: 1;">&times;</button>
        </div>

        <form id="edit_log_form" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Category *</span>
                    <select name="category" id="edit_log_category" required style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <option value="plants">🌿 Plants Procurement</option>
                        <option value="pots">🪴 Pots Procurement</option>
                        <option value="boxes">📦 Boxes &amp; Packaging</option>
                        <option value="branding">🏷️ Branding Items</option>
                        <option value="other">📎 Other / Miscellaneous</option>
                    </select>
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Item Name *</span>
                    <input type="text" name="item_name" id="edit_log_item_name" required style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 600;">
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Quantity Added *</span>
                    <input type="number" name="quantity_added" id="edit_log_quantity_added" required min="1" oninput="calculateLogModalTotal('edit_log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                </label>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Amount Per Unit (₹)</span>
                        <input type="number" name="amount_per_unit" id="edit_log_amount_per_unit" step="0.01" min="0" oninput="calculateLogModalTotal('edit_log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 600; font-family: 'IBM Plex Mono', monospace;">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Other Expenses (₹)</span>
                        <input type="number" name="other_expenses" id="edit_log_other_expenses" step="0.01" min="0" oninput="calculateLogModalTotal('edit_log')" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 600; font-family: 'IBM Plex Mono', monospace;">
                    </label>
                </div>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Total Amount (₹) *</span>
                    <input type="number" name="total_amount" id="edit_log_total_amount" step="0.01" min="0" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 700; font-family: 'IBM Plex Mono', monospace;">
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Notes / Batch Details</span>
                    <textarea name="notes" id="edit_log_notes" rows="2" style="padding: 9px 12px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); resize: vertical;"></textarea>
                </label>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px;">
                    <button type="button" class="btn" onclick="closeEditLogModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border);">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 8px 20px; font-weight: 600;">Update Log Batch</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Hidden Forms for Confirmation Submissions -->
<form id="reset-requirement-form" method="POST" action="" style="display: none;">
    @csrf
</form>

<form id="delete-log-form" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<!-- Modal: Project Spend Breakdown -->
<div id="spend-breakdown-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.55); backdrop-filter: blur(2px); z-index: 200; align-items: center; justify-content: center;" onclick="if(event.target === this) closeSpendBreakdownModal()">
    <div class="card" style="width: 92%; max-width: 780px; max-height: 90vh; overflow-y: auto; padding: 24px; border-radius: 14px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border); box-shadow: 0 16px 40px rgba(0,0,0,0.2);">
        
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; border-bottom: 1px solid var(--color-border); padding-bottom: 14px;">
            <div>
                <h3 style="margin: 0; font-size: 1.2rem; font-weight: 800; color: var(--color-text); display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </span>
                    Project Spend Breakdown
                </h3>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 4px;">
                    Category-wise financial distribution @if($project->title) for <strong>{{ $project->title }}</strong> &bull; @else &bull; @endif Client: <strong>{{ $project->client_name ?: 'N/A' }}</strong>
                </div>
            </div>
            <button type="button" onclick="closeSpendBreakdownModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--color-text-muted); line-height: 1; padding: 4px;">&times;</button>
        </div>

        <!-- Top 3 Summary Metric Cards -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 22px;">
            <!-- Total Spent -->
            <div style="padding: 14px 16px; border-radius: 10px; border: 1.5px solid rgba(99, 102, 241, 0.25); background: rgba(99, 102, 241, 0.04);">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: #6366f1; letter-spacing: 0.5px; margin-bottom: 4px;">Total Spent</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); font-family: 'IBM Plex Mono', monospace;">
                    ₹{{ number_format($totalSpend, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 4px;">
                    <strong>{{ $spendPercent }}%</strong> of budget utilized
                </div>
            </div>

            <!-- Project Budget -->
            <div style="padding: 14px 16px; border-radius: 10px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: var(--color-text-muted); letter-spacing: 0.5px; margin-bottom: 4px;">Project Budget</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--color-text); font-family: 'IBM Plex Mono', monospace;">
                    ₹{{ number_format($projectValue, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 4px;">
                    Target budget allocation
                </div>
            </div>

            <!-- Budget Remaining / Over -->
            <div style="padding: 14px 16px; border-radius: 10px; border: 1.5px solid {{ $isOverBudget ? 'rgba(239, 68, 68, 0.35)' : 'rgba(16, 185, 129, 0.35)' }}; background: {{ $isOverBudget ? 'rgba(239, 68, 68, 0.05)' : 'rgba(16, 185, 129, 0.05)' }};">
                <div style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; color: {{ $isOverBudget ? '#dc2626' : '#059669' }}; letter-spacing: 0.5px; margin-bottom: 4px;">
                    {{ $isOverBudget ? 'Budget Exceeded' : 'Budget Remaining' }}
                </div>
                <div style="font-size: 1.35rem; font-weight: 800; color: {{ $isOverBudget ? '#dc2626' : '#059669' }}; font-family: 'IBM Plex Mono', monospace;">
                    ₹{{ number_format($isOverBudget ? ($totalSpend - $projectValue) : $remainingBudget, 2) }}
                </div>
                <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 4px;">
                    @if($isOverBudget)
                        <span style="color: #dc2626; font-weight: 600;">⚠️ ₹{{ number_format($totalSpend - $projectValue, 2) }} over limit</span>
                    @else
                        {{ $projectValue > 0 ? (int) round(($remainingBudget / $projectValue) * 100) : 0 }}% available funds
                    @endif
                </div>
            </div>
        </div>

        <!-- Category Breakdown Table -->
        <div style="border: 1.5px solid var(--color-border); border-radius: 10px; overflow: hidden; background: var(--color-surface); margin-bottom: 20px;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.84rem;">
                <thead>
                    <tr style="background: var(--color-surface-alt, #f8fafc); border-bottom: 1px solid var(--color-border);">
                        <th style="padding: 10px 14px; font-weight: 700; font-size: 0.74rem; text-transform: uppercase; color: var(--color-text-muted);">Expense Category</th>
                        <th style="padding: 10px 14px; font-weight: 700; font-size: 0.74rem; text-transform: uppercase; color: var(--color-text-muted);">Cost Source</th>
                        <th style="padding: 10px 14px; font-weight: 700; font-size: 0.74rem; text-transform: uppercase; color: var(--color-text-muted); text-align: center;">Records</th>
                        <th style="padding: 10px 14px; font-weight: 700; font-size: 0.74rem; text-transform: uppercase; color: var(--color-text-muted); text-align: right;">Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categorySpend as $catKey => $catData)
                        <tr style="border-bottom: 1px solid var(--color-border); transition: background 0.15s ease;" onmouseover="this.style.background='var(--color-background-soft, #f8fafc)'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 11px 14px; font-weight: 600; color: var(--color-text);">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="font-size: 1.1rem; line-height: 1;">{{ $catData['icon'] }}</span>
                                    <span>{{ $catData['label'] }}</span>
                                </div>
                            </td>
                            <td style="padding: 11px 14px; font-size: 0.78rem; color: var(--color-text-muted);">
                                @if($catKey === 'shipping')
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: rgba(6, 182, 212, 0.08); color: #0891b2; padding: 2px 7px; border-radius: 4px; font-weight: 600; font-size: 0.72rem; border: 1px solid rgba(6, 182, 212, 0.25);">
                                        Couriers (Booked Orders)
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: var(--color-background-soft); color: var(--color-text-muted); padding: 2px 7px; border-radius: 4px; font-weight: 500; font-size: 0.72rem; border: 1px solid var(--color-border);">
                                        Procurement Entries
                                    </span>
                                @endif
                            </td>
                            <td style="padding: 11px 14px; text-align: center; font-size: 0.8rem; color: var(--color-text);">
                                @if($catKey === 'shipping')
                                    <span style="font-weight: 600;">{{ $catData['count'] }}</span> <span style="font-size: 0.72rem; color: var(--color-text-muted);">orders</span>
                                @else
                                    <span style="font-weight: 600;">{{ $catData['count'] }}</span> <span style="font-size: 0.72rem; color: var(--color-text-muted);">logs</span>
                                @endif
                            </td>
                            <td style="padding: 11px 14px; text-align: right; font-family: 'IBM Plex Mono', monospace; font-weight: 700; color: {{ $catData['amount'] > 0 ? 'var(--color-text)' : 'var(--color-text-muted)' }}; font-size: 0.90rem;">
                                ₹{{ number_format($catData['amount'], 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: var(--color-surface-alt, #f8fafc); font-weight: 800; border-top: 2px solid var(--color-border);">
                        <td colspan="2" style="padding: 12px 14px; color: var(--color-text);">
                            Total Project Expenditure
                        </td>
                        <td style="padding: 12px 14px; text-align: center; font-size: 0.82rem; color: var(--color-text);">
                            {{ array_sum(array_column($categorySpend, 'count')) }} entries
                        </td>
                        <td style="padding: 12px 14px; text-align: right; font-family: 'IBM Plex Mono', monospace; font-size: 1rem; color: #6366f1;">
                            ₹{{ number_format($totalSpend, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Actions Footer -->
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; border-top: 1px solid var(--color-border); padding-top: 16px;">
            <button type="button" class="btn btn-secondary" onclick="closeSpendBreakdownModal(); openLogModal('plants');" style="padding: 8px 16px; font-size: 0.82rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;">
                <span>+ Log Procurement Expense</span>
            </button>
            <button type="button" class="btn btn-primary" onclick="closeSpendBreakdownModal()" style="padding: 8px 24px; font-weight: 600; font-size: 0.84rem;">
                Close
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const projectRequirementsByCategory = @json($requirementsByCategory);

    function populateLogItemsForCategory(category, selectedItemName = null) {
        const select = document.getElementById('log_item_name_select');
        const customInput = document.getElementById('log_custom_item_input');
        
        if (!select) return;

        // Clear existing options
        select.innerHTML = '';
        
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = '-- Select Requirement Item --';
        select.appendChild(defaultOpt);
        
        const items = projectRequirementsByCategory[category] || [];
        let itemFound = false;
        
        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.name;
            opt.textContent = item.label;
            opt.dataset.category = category;
            opt.dataset.qty = item.quantity;
            if (selectedItemName && selectedItemName === item.name) {
                opt.selected = true;
                itemFound = true;
            }
            select.appendChild(opt);
        });
        
        // Add custom item option
        const customOpt = document.createElement('option');
        customOpt.value = '__custom__';
        customOpt.textContent = '+ Enter Custom Item Name...';
        if (selectedItemName && !itemFound && selectedItemName !== '') {
            customOpt.selected = true;
        }
        select.appendChild(customOpt);
        
        // Auto-select
        if (!selectedItemName) {
            if (items.length > 0) {
                select.selectedIndex = 1;
                onLogItemSelect(select.value);
            } else {
                select.value = '__custom__';
                onLogItemSelect('__custom__');
            }
        } else {
            onLogItemSelect(select.value);
            if (select.value === '__custom__' && selectedItemName) {
                customInput.value = selectedItemName;
            }
        }
    }

    function onLogCategoryChange(cat) {
        populateLogItemsForCategory(cat);
    }

    function onLogItemSelect(val) {
        const customInput = document.getElementById('log_custom_item_input');
        const select = document.getElementById('log_item_name_select');

        if (val === '__custom__') {
            customInput.style.display = 'block';
            customInput.required = true;
            customInput.name = 'item_name';
            select.removeAttribute('name');
            customInput.focus();
        } else {
            customInput.style.display = 'none';
            customInput.required = false;
            customInput.removeAttribute('name');
            select.name = 'item_name';
        }
    }

    function openLogModal(defaultCategory = 'plants') {
        const catSelect = document.getElementById('log_category_select');
        if (catSelect) {
            catSelect.value = defaultCategory;
        }
        populateLogItemsForCategory(defaultCategory);
        document.getElementById('log-procurement-modal').style.display = 'flex';
    }

    function closeLogModal() {
        document.getElementById('log-procurement-modal').style.display = 'none';
    }

    function calculateReqModalTotal(prefix) {
        const procuredQtyInput = document.getElementById(`${prefix}_req_purchased_qty`);
        const priceInput = document.getElementById(`${prefix}_req_amount_per_unit`);
        const totalInput = document.getElementById(`${prefix}_req_total_amount`);

        if (!procuredQtyInput || !totalInput) return;

        const procuredQty = parseFloat(procuredQtyInput.value) || 0;
        const price = parseFloat(priceInput ? priceInput.value : 0) || 0;

        const calculated = (procuredQty * price);
        totalInput.value = calculated > 0 ? calculated.toFixed(2) : '';
    }

    function openAddReqModal() {
        document.getElementById('add_req_name').value = '';
        document.getElementById('add_req_quantity').value = '1';
        document.getElementById('add_req_purchased_qty').value = '0';
        document.getElementById('add_req_amount_per_unit').value = '';
        document.getElementById('add_req_total_amount').value = '';
        document.getElementById('add-requirement-modal').style.display = 'flex';
    }

    function closeAddReqModal() {
        document.getElementById('add-requirement-modal').style.display = 'none';
    }

    function openEditReqModal(index, category, name, targetQty, purchasedQty, amountPerUnit, totalAmount, updateUrl, catLabel, unitSuffix) {
        const form = document.getElementById('edit_requirement_form');
        form.action = updateUrl;

        // Hidden inputs to preserve master project requirement
        document.getElementById('edit_req_category').value = category;
        document.getElementById('edit_req_name').value = name;
        document.getElementById('edit_req_quantity').value = targetQty || '1';

        // Read-only info displays
        const badge = document.getElementById('edit_req_category_badge');
        if (badge) {
            badge.textContent = catLabel || category.replace('_', ' ');
        }
        const nameDisplay = document.getElementById('edit_req_name_display');
        if (nameDisplay) {
            nameDisplay.textContent = name || '—';
        }
        const targetDisplay = document.getElementById('edit_req_target_display');
        if (targetDisplay) {
            targetDisplay.textContent = `${Number(targetQty || 0).toLocaleString()} ${unitSuffix || 'units'}`;
        }

        // Editable inputs
        document.getElementById('edit_req_purchased_qty').value = (purchasedQty !== undefined && purchasedQty !== null) ? purchasedQty : '0';
        document.getElementById('edit_req_amount_per_unit').value = (amountPerUnit && amountPerUnit > 0) ? amountPerUnit : '';
        
        const procQty = parseFloat(purchasedQty) || 0;
        const rate = parseFloat(amountPerUnit) || 0;
        const calculated = procQty * rate;
        const finalTotal = (totalAmount && totalAmount > 0) ? totalAmount : (calculated > 0 ? calculated : '');
        document.getElementById('edit_req_total_amount').value = finalTotal !== '' ? parseFloat(finalTotal).toFixed(2) : '';

        document.getElementById('edit-requirement-modal').style.display = 'flex';
    }

    function closeEditReqModal() {
        document.getElementById('edit-requirement-modal').style.display = 'none';
    }

    function confirmResetRequirement(resetUrl, name) {
        const msg = `Are you sure you want to reset the requirement "<strong>${name}</strong>"?<br><br><span style="font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.4; display: block;">The specification and target quantity will be kept, but procured count, spend amount, and associated procurement logs will be reset to zero.</span>`;

        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Reset Requirement',
                message: msg,
                confirmText: 'Reset Requirement',
                cancelText: 'Cancel',
                isWarning: true
            }, function() {
                const form = document.getElementById('reset-requirement-form');
                form.action = resetUrl;
                form.submit();
            });
        } else if (confirm(`Are you sure you want to reset the requirement "${name}"?\n\nThe specification and target quantity will be kept, but procured count, spend amount, and associated procurement logs will be reset to zero.`)) {
            const form = document.getElementById('reset-requirement-form');
            form.action = resetUrl;
            form.submit();
        }
    }

    function confirmDeleteLog(deleteUrl, itemName, qty) {
        const msg = `Are you sure you want to delete this procurement entry for "<strong>${itemName}</strong>" (${qty} units)?<br><br><span style="font-size: 0.85rem; color: var(--color-text-muted); line-height: 1.4; display: block;">This will remove this procurement record and reduce the procured quantity and total spend accordingly.</span>`;

        if (typeof window.customConfirm === 'function') {
            window.customConfirm({
                title: 'Delete Procurement Entry',
                message: msg,
                confirmText: 'Delete Entry',
                cancelText: 'Cancel',
                isDanger: true
            }, function() {
                const form = document.getElementById('delete-log-form');
                form.action = deleteUrl;
                form.submit();
            });
        } else if (confirm(`Delete this procurement entry for ${itemName} (${qty} units)?`)) {
            const form = document.getElementById('delete-log-form');
            form.action = deleteUrl;
            form.submit();
        }
    }

    function calculateLogModalTotal(prefix) {
        const qtyInput = document.getElementById(`${prefix}_quantity_added`);
        const priceInput = document.getElementById(`${prefix}_amount_per_unit`);
        const extraInput = document.getElementById(`${prefix}_other_expenses`);
        const totalInput = document.getElementById(`${prefix}_total_amount`);

        if (!qtyInput || !totalInput) return;

        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const extra = parseFloat(extraInput.value) || 0;

        const calculated = (qty * price) + extra;
        totalInput.value = calculated > 0 ? calculated.toFixed(2) : '';
    }

    function filterOrders(group) {
        // Toggle selected styling on overview cards
        document.querySelectorAll('.overview-card').forEach(card => {
            card.style.borderColor = 'var(--color-border)';
            card.style.background = 'var(--color-background)';
        });
        
        const activeCard = document.getElementById('overview-card-' + group);
        if (activeCard) {
            activeCard.style.borderColor = 'var(--color-brand-strong)';
            activeCard.style.background = 'var(--color-brand-soft)';
        }

        // Filter table rows
        const rows = document.querySelectorAll('.project-order-row');
        let count = 0;

        rows.forEach(row => {
            const rowGroup = row.getAttribute('data-status-group');
            if (group === 'all' || rowGroup === group) {
                row.style.display = 'table-row';
                count++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update count and label text
        document.getElementById('filtered-orders-count').innerText = count;
        
        const labels = {
            'all': 'All',
            'unbooked': 'Unbooked',
            'booked': 'Booked',
            'manifested': 'Manifested',
            'in_transit': 'In Transit',
            'ofd': 'Out for Delivery (OFD)',
            'ndr': 'NDR / Delivery Exception',
            'delivered': 'Delivered',
            'rto': 'RTO (Returned)',
            'cancelled': 'Cancelled'
        };
        
        document.getElementById('orders-filter-label').innerText = labels[group] || 'All';

        // Open the modal
        document.getElementById('orders-modal').style.display = 'flex';
    }

    function closeOrdersModal() {
        document.getElementById('orders-modal').style.display = 'none';
        
        // Reset card highlights to default style on close
        document.querySelectorAll('.overview-card').forEach(card => {
            card.style.borderColor = 'var(--color-border)';
            card.style.background = 'var(--color-background)';
        });
    }

    function openEditLogModal(id, category, itemName, qty, unitPrice, otherExpenses, totalAmount, notes, updateUrl) {
        const form = document.getElementById('edit_log_form');
        form.action = updateUrl;
        document.getElementById('edit_log_category').value = category;
        document.getElementById('edit_log_item_name').value = itemName;
        document.getElementById('edit_log_quantity_added').value = qty;
        document.getElementById('edit_log_amount_per_unit').value = unitPrice > 0 ? unitPrice : '';
        document.getElementById('edit_log_other_expenses').value = otherExpenses > 0 ? otherExpenses : '';
        document.getElementById('edit_log_total_amount').value = totalAmount > 0 ? totalAmount : '';
        document.getElementById('edit_log_notes').value = notes || '';
        document.getElementById('edit-log-modal').style.display = 'flex';
    }

    function closeEditLogModal() {
        document.getElementById('edit-log-modal').style.display = 'none';
    }

    function openSpendBreakdownModal() {
        const modal = document.getElementById('spend-breakdown-modal');
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function closeSpendBreakdownModal() {
        const modal = document.getElementById('spend-breakdown-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    // Keyboard support: ESC to close any open modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeLogModal();
            closeEditLogModal();
            closeAddReqModal();
            closeEditReqModal();
            closeOrdersModal();
            closeSpendBreakdownModal();
        }
    });
</script>
@endpush
@endsection
