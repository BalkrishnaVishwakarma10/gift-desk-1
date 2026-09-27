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
                $totalSpend = (float) $project->procurementLogs()->sum('total_amount');
                $projectValue = (float) ($project->project_value ?? 0);
                $spendPercent = $projectValue > 0 ? (int) min(100, round(($totalSpend / $projectValue) * 100)) : 0;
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

                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 600; margin-bottom: 6px;">
                            <span>Total Spend Amount</span>
                            <span style="color: #6366f1;">{{ $spendPercent }}%</span>
                        </div>
                        <div style="background: var(--color-border); height: 8px; border-radius: 4px; overflow: hidden;">
                            <div style="width: {{ $spendPercent }}%; background: #6366f1; height: 100%;"></div>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 4px;">₹{{ number_format($totalSpend, 2) }} / ₹{{ number_format($projectValue, 2) }} budget</div>
                    </div>
                </div>
            </div>

            <!-- Project Requirements & Procurement Progress Table -->
            <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    Project Requirements & Procurement Progress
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
                                    <th style="width: 20%; font-size: 0.75rem;">SPECIFICATION</th>
                                    <th style="width: 9%; font-size: 0.75rem;">SIZE</th>
                                    <th style="width: 13%; font-size: 0.75rem;">TARGET</th>
                                    <th style="width: 14%; font-size: 0.75rem;">PROCURED QTY</th>
                                    <th style="width: 12%; font-size: 0.75rem;">SPEND</th>
                                    <th style="width: 19%; font-size: 0.75rem;">PROGRESS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reqsList as $idx => $req)
                                    @php
                                        $catKey = $req['category'] ?? 'general';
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
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="padding: 24px; text-align: center; color: var(--color-text-muted); font-size: 0.88rem;">
                        No requirements configured for this project. Update project details to add plant names, pots, boxes, or branding requirements.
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
        <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Procurement Activity Log
        </div>
        <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 16px;">History of logged plant, pot, and packaging purchase batches.</div>

        <div style="display: flex; flex-direction: column; gap: 10px;">
            @forelse($project->procurementLogs->sortByDesc('created_at') as $log)
                <div style="padding: 12px 16px; border: 1.5px solid var(--color-border); border-radius: 8px; background: var(--color-background); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <div style="font-size: 0.9rem; font-weight: 600; color: var(--color-text);">
                            <span class="badge badge-info" style="font-size: 0.7rem; text-transform: uppercase; margin-right: 6px;">{{ $log->category }}</span>
                            +{{ $log->quantity_added }} {{ $log->item_name }}
                        </div>
                        @if($log->notes)
                            <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-top: 2px;">{{ $log->notes }}</div>
                        @endif
                    </div>

                    <div style="font-size: 0.78rem; color: var(--color-text-muted); text-align: right;">
                        Logged by <strong>{{ $log->user->name ?? 'User' }}</strong><br>
                        {{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '—' }}
                    </div>
                </div>
            @empty
                <div style="padding: 24px; text-align: center; color: var(--color-text-muted); font-size: 0.85rem;">
                    No procurement batches logged yet. Click "Log Procurement Batch" above to record purchases.
                </div>
            @endforelse
        </div>
    </div>

</div>

@php
    $plantsReqs = [];
    $potsReqs = [];
    $boxesReqs = [];
    $brandingReqs = [];
    
    foreach ($project->requirements_list as $r) {
        $cat = $r['category'] ?? '';
        if ($cat === 'plants_name') {
            $plantsReqs[] = $r;
        } elseif (in_array($cat, ['pot_type', 'pot_size'])) {
            $potsReqs[] = $r;
        } elseif (in_array($cat, ['master_box_type', 'sub_box_type', 'box_pack_size', 'other'])) {
            $boxesReqs[] = $r;
        } elseif ($cat === 'brandings') {
            $brandingReqs[] = $r;
        }
    }
@endphp
<!-- Modal: Log Procurement Batch -->
<div id="log-procurement-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;">
    <div class="card" style="width: 90%; max-width: 500px; padding: 24px; border-radius: 12px; background: var(--color-surface, #ffffff); border: 1.5px solid var(--color-border);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 10px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text);">Log Procurement Batch</h3>
            <button type="button" onclick="closeLogModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--color-text-muted);">&times;</button>
        </div>

        <form method="POST" action="{{ route('fulfillment.log-procurement', $project) }}">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Category *</span>
                    <select name="category" onchange="onModalCategoryChange(this.value)" required style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <option value="">Select Category</option>
                        <option value="plants">Plants Procurement</option>
                        <option value="pots">Pots Procurement</option>
                        <option value="boxes">Boxes Procurement</option>
                        <option value="branding">Branding Items</option>
                    </select>
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Item Name / Variety *</span>
                    <select id="modal_item_name_select" name="item_name" required style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <!-- Dynamically populated -->
                    </select>
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Quantity Added *</span>
                    <input type="number" name="quantity_added" id="modal_quantity_added" required min="1" placeholder="e.g. 500" oninput="calculateModalTotal()" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                </label>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Amount Per Unit</span>
                        <input type="number" name="amount_per_unit" id="modal_amount_per_unit" step="0.01" min="0" placeholder="e.g. 10.00" oninput="calculateModalTotal()" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>

                    <label style="display: flex; flex-direction: column; gap: 4px;">
                        <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Other Expenses <small>(rent, tax, etc.)</small></span>
                        <input type="number" name="other_expenses" id="modal_other_expenses" step="0.01" min="0" placeholder="e.g. 1500.00" oninput="calculateModalTotal()" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                    </label>
                </div>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Total Amount *</span>
                    <input type="number" name="total_amount" id="modal_total_amount" required step="0.01" min="0" placeholder="Auto-calculated or manual" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); font-weight: 700;">
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Notes / Batch Details</span>
                    <textarea name="notes" rows="2" placeholder="Supplier name, invoice number, inspection notes..." style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text); resize: vertical;"></textarea>
                </label>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px;">
                    <button type="button" class="btn" onclick="closeLogModal()" style="padding: 8px 16px; border: 1.5px solid var(--color-border);">Cancel</button>
                    <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-weight: 600;">Log Batch</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const reqs = {
        plants: @json($plantsReqs),
        pots: @json($potsReqs),
        boxes: @json($boxesReqs),
        branding: @json($brandingReqs)
    };

    function onModalCategoryChange(category) {
        const select = document.getElementById('modal_item_name_select');
        select.innerHTML = '<option value="">Select Item</option>';
        if (reqs[category]) {
            reqs[category].forEach(item => {
                const option = document.createElement('option');
                option.value = item.name;
                option.textContent = `${item.name} (Target: ${item.quantity})`;
                select.appendChild(option);
            });
        }
    }

    function openLogModal() {
        document.getElementById('log-procurement-modal').style.display = 'flex';
        const catSelect = document.querySelector('select[name="category"]');
        if (catSelect) {
            catSelect.value = 'plants';
            onModalCategoryChange('plants');
        }
    }
    function closeLogModal() {
        document.getElementById('log-procurement-modal').style.display = 'none';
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

    function calculateModalTotal() {
        const qtyInput = document.getElementById('modal_quantity_added');
        const priceInput = document.getElementById('modal_amount_per_unit');
        const extraInput = document.getElementById('modal_other_expenses');
        const totalInput = document.getElementById('modal_total_amount');

        if (!qtyInput || !totalInput) return;

        const qty = parseFloat(qtyInput.value) || 0;
        const price = parseFloat(priceInput.value) || 0;
        const extra = parseFloat(extraInput.value) || 0;

        const calculated = (qty * price) + extra;
        totalInput.value = calculated > 0 ? calculated.toFixed(2) : '';
    }

    function closeOrdersModal() {
        document.getElementById('orders-modal').style.display = 'none';
        
        // Reset card highlights to default style on close
        document.querySelectorAll('.overview-card').forEach(card => {
            card.style.borderColor = 'var(--color-border)';
            card.style.background = 'var(--color-background)';
        });
    }
</script>
@endpush
@endsection
