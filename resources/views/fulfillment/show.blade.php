@extends('layouts.app')

@section('page_title', 'Project Fulfillment: ' . $project->name)
@section('page_subtitle', 'Monitor and manage plant procurement, pot specs, box readiness, branding, and courier shipping')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    <!-- Top Navigation Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
        <div>
            <a href="{{ route('fulfillment.index') }}" style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; color: var(--color-brand-strong); font-weight: 600; text-decoration: none; margin-bottom: 6px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to Project Fulfillment List
            </a>
            <h1 style="margin: 0; font-size: 1.5rem; font-weight: 700; color: var(--color-text); font-family: Outfit, sans-serif;">
                {{ $project->name }} <span style="font-size: 1rem; color: var(--color-text-muted); font-weight: 400;">({{ $project->code }})</span>
            </h1>
        </div>

        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn btn-primary" onclick="openLogModal()" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; padding: 10px 16px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Log Procurement Batch
            </button>
        </div>
    </div>

    <!-- Main Update Form Wrap -->
    <form method="POST" action="{{ route('fulfillment.update', $project) }}">
        @csrf
        @method('PUT')

        <div style="display: flex; flex-direction: column; gap: 24px;">

            <!-- Overview Card: Fulfillment Status & Progress Summary -->
            <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 14px;">
                    <div>
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase;">Project Fulfillment Status</div>
                        <div style="font-size: 0.9rem; color: var(--color-text-muted); margin-top: 2px;">Client: <strong style="color: var(--color-text);">{{ $project->client_name ?: 'N/A' }}</strong> &bull; Total Orders: <strong style="color: var(--color-text);">{{ $totalOrders }}</strong></div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px;">
                        <label style="font-size: 0.85rem; font-weight: 600; color: var(--color-text);">Current Stage:</label>
                        <select name="fulfillment_status" style="padding: 10px 14px; border: 1.5px solid var(--color-border); border-radius: 8px; font-size: 0.9rem; font-weight: 600; background: var(--color-background); color: var(--color-text);">
                            <option value="planning" {{ $fulfillment->fulfillment_status === 'planning' ? 'selected' : '' }}>Planning</option>
                            <option value="in_procurement" {{ $fulfillment->fulfillment_status === 'in_procurement' ? 'selected' : '' }}>In Procurement</option>
                            <option value="ready_for_dispatch" {{ $fulfillment->fulfillment_status === 'ready_for_dispatch' ? 'selected' : '' }}>Ready For Dispatch</option>
                            <option value="partially_shipped" {{ $fulfillment->fulfillment_status === 'partially_shipped' ? 'selected' : '' }}>Partially Shipped</option>
                            <option value="completed" {{ $fulfillment->fulfillment_status === 'completed' ? 'selected' : '' }}>Completed</option>
                        </select>

                        <button type="submit" class="btn btn-primary" style="padding: 10px 20px; font-weight: 600;">Save Changes</button>
                    </div>
                </div>

                <!-- Progress Meters Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; border-top: 1px solid var(--color-border); padding-top: 20px;">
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
                    ];
                @endphp

                @if(count($reqsList) > 0)
                    <div style="border: 1.5px solid var(--color-border); border-radius: 10px; overflow: hidden; background: var(--color-background);">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.88rem;">
                            <thead>
                                <tr style="background: var(--color-background-soft, #f8fafc); border-bottom: 1.5px solid var(--color-border);">
                                    <th style="padding: 12px 16px; font-weight: 600; color: var(--color-text-muted); width: 18%;">REQUIREMENT TYPE</th>
                                    <th style="padding: 12px 16px; font-weight: 600; color: var(--color-text-muted); width: 22%;">SPECIFICATION</th>
                                    <th style="padding: 12px 16px; font-weight: 600; color: var(--color-text-muted); width: 15%;">TARGET REQUIRED</th>
                                    <th style="padding: 12px 16px; font-weight: 600; color: var(--color-text-muted); width: 15%;">PROCURED / READY QTY</th>
                                    <th style="padding: 12px 16px; font-weight: 600; color: var(--color-text-muted); width: 30%;">PROCUREMENT PROGRESS</th>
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

                                        $progressPct = (int) min(100, round(($purchasedQty / $targetQty) * 100));

                                        $barColor = '#3b82f6';
                                        if ($progressPct >= 100) {
                                            $barColor = '#10b981';
                                        } elseif ($progressPct > 0) {
                                            $barColor = '#0284c7';
                                        } else {
                                            $barColor = '#94a3b8';
                                        }
                                    @endphp

                                    <tr style="border-bottom: 1px solid var(--color-border);">
                                        <td style="padding: 14px 16px; vertical-align: middle;">
                                            <span class="badge {{ $meta['badgeClass'] }}" style="font-size: 0.75rem; padding: 4px 8px; border-radius: 6px; border: none; font-weight: 600;">
                                                {{ $meta['label'] }}
                                            </span>
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][category]" value="{{ $catKey }}">
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][name]" value="{{ $req['name'] }}">
                                            <input type="hidden" name="requirements_progress[{{ $idx }}][target_qty]" value="{{ $targetQty }}">
                                        </td>

                                        <td style="padding: 14px 16px; vertical-align: middle; font-weight: 600; color: var(--color-text);">
                                            {{ $req['name'] }}
                                        </td>

                                        <td style="padding: 14px 16px; vertical-align: middle; color: var(--color-text);">
                                            <strong style="font-size: 0.95rem;">{{ $targetQty }}</strong>
                                            <small style="color: var(--color-text-muted);">{{ $catKey === 'plants_name' ? 'plants' : ($catKey === 'box_pack_size' ? 'per box' : 'units') }}</small>
                                        </td>

                                        <td style="padding: 14px 16px; vertical-align: middle;">
                                            <input type="number" name="requirements_progress[{{ $idx }}][purchased_qty]" value="{{ $purchasedQty }}" min="0" style="width: 100px; padding: 6px 10px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.9rem; font-weight: 600; background: var(--color-background); color: var(--color-text);">
                                        </td>

                                        <td style="padding: 14px 16px; vertical-align: middle;">
                                            <!-- Sleek Progress Bar as shown in user reference image -->
                                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; font-weight: 700;">
                                                    <span style="color: var(--color-text-muted); font-size: 0.78rem;">{{ $meta['label'] }}</span>
                                                    <span style="color: {{ $barColor }}; font-size: 0.82rem;">{{ $progressPct }}%</span>
                                                </div>

                                                <div style="background: #e2e8f0; height: 8px; border-radius: 4px; overflow: hidden; width: 100%;">
                                                    <div style="width: {{ $progressPct }}%; background: {{ $barColor }}; height: 100%; border-radius: 4px; transition: width 0.3s ease;"></div>
                                                </div>

                                                <div style="font-size: 0.76rem; color: var(--color-text-muted); margin-top: 1px;">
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

            <!-- Card 3: Branding Items Readiness -->
            <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    Branding Requirements Readiness
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 16px;">Monitor individual readiness for project branding materials.</div>

                @php
                    $brandingList = is_array($project->branding) ? $project->branding : [];
                    $brandingStatuses = $fulfillment->branding_status ?? [];
                @endphp

                @if(count($brandingList) > 0)
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px;">
                        @foreach($brandingList as $item)
                            @php
                                $curStatus = $brandingStatuses[$item] ?? 'pending';
                            @endphp
                            <div style="padding: 14px 16px; border: 1.5px solid var(--color-border); border-radius: 10px; background: var(--color-background); display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 0.9rem; color: var(--color-text);">{{ $item }}</strong>
                                <select name="branding_status[{{ $item }}]" style="padding: 6px 10px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.82rem; font-weight: 600; background: var(--color-background-soft); color: var(--color-text);">
                                    <option value="pending" {{ $curStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="in_production" {{ $curStatus === 'in_production' ? 'selected' : '' }}>In Production</option>
                                    <option value="ready" {{ $curStatus === 'ready' ? 'selected' : '' }}>Ready / Procured</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size: 0.85rem; color: var(--color-text-muted); font-style: italic;">No specific branding requirements specified for this project.</div>
                @endif
            </div>

            <!-- Card 4: Courier & Shipping Progress Breakdown -->
            <div class="card" style="padding: 24px; border-radius: 12px; border: 1.5px solid var(--color-border); background: var(--color-background-soft);">
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2" ry="2"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                    Courier & Dispatch Overview
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted); margin-bottom: 20px;">Shipping status breakdown across all project orders.</div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px;">
                    <div style="padding: 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center;">
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Total Orders</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: var(--color-text); margin-top: 4px;">{{ $totalOrders }}</div>
                    </div>

                    <div style="padding: 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center;">
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Unbooked</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: #ef4444; margin-top: 4px;">{{ $unbooked }}</div>
                    </div>

                    <div style="padding: 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center;">
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Booked</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: #f59e0b; margin-top: 4px;">{{ $booked }}</div>
                    </div>

                    <div style="padding: 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center;">
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">Manifested</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: #3b82f6; margin-top: 4px;">{{ $manifested }}</div>
                    </div>

                    <div style="padding: 14px; border-radius: 8px; border: 1.5px solid var(--color-border); background: var(--color-background); text-align: center;">
                        <div style="font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); text-transform: uppercase;">In Transit / Delivered</div>
                        <div style="font-size: 1.5rem; font-weight: 700; color: #10b981; margin-top: 4px;">{{ $inTransit + $delivered }}</div>
                    </div>
                </div>
            </div>

        </div>
    </form>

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
                        {{ $log->created_at->format('d M Y, h:i A') }}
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

<!-- Modal: Log Procurement Batch -->
<div id="log-procurement-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 200; align-items: center; justify-content: center;">
    <div class="card" style="width: 90%; max-width: 500px; padding: 24px; border-radius: 12px; background: var(--color-background-soft); border: 1.5px solid var(--color-border);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--color-border); padding-bottom: 10px;">
            <h3 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: var(--color-text);">Log Procurement Batch</h3>
            <button type="button" onclick="closeLogModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--color-text-muted);">&times;</button>
        </div>

        <form method="POST" action="{{ route('fulfillment.log-procurement', $project) }}">
            @csrf
            <div style="display: flex; flex-direction: column; gap: 14px;">
                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Category *</span>
                    <select name="category" required style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                        <option value="plants">Plants Procurement</option>
                        <option value="pots">Pots Procurement</option>
                        <option value="boxes">Boxes Procurement</option>
                        <option value="branding">Branding Items</option>
                    </select>
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Item Name / Variety *</span>
                    <input type="text" name="item_name" required placeholder="e.g. Jade Plant 4 inch, Brown Box 5-layer" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
                </label>

                <label style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--color-text-muted);">Quantity Added *</span>
                    <input type="number" name="quantity_added" required min="1" placeholder="e.g. 500" style="padding: 9px; border: 1.5px solid var(--color-border); border-radius: 6px; font-size: 0.88rem; background: var(--color-background); color: var(--color-text);">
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
    function openLogModal() {
        document.getElementById('log-procurement-modal').style.display = 'flex';
    }
    function closeLogModal() {
        document.getElementById('log-procurement-modal').style.display = 'none';
    }
</script>
@endpush
@endsection
