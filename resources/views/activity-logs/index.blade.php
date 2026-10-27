@extends('layouts.app')

@section('page_title', 'Activity Logs')
@section('page_subtitle', 'Comprehensive audit trail for every system event, update, and batch import')

@section('content')
    <!-- Filter & Search Toolbar -->
    <div class="card" style="padding: 6px 12px; margin-bottom: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form method="GET" action="{{ route('activity-logs.index') }}" style="display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <!-- Search Keyword -->
            <label style="flex: 2; max-width: 200px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Search Logs</span>
                <div style="position: relative; display: flex; align-items: center;">
                    <svg style="position: absolute; left: 8px; width: 13px; height: 13px; color: var(--color-muted); pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, Project, User..." style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 8px 0 28px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
                </div>
            </label>

            <!-- Module Filter -->
            <label style="flex: 1; min-width: 120px; max-width: 150px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Module</span>
                <select name="module" style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 20px 0 8px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Modules</option>
                    <option value="orders" {{ request('module') === 'orders' ? 'selected' : '' }}>Orders</option>
                    <option value="projects" {{ request('module') === 'projects' ? 'selected' : '' }}>Projects</option>
                    <option value="shipments" {{ request('module') === 'shipments' ? 'selected' : '' }}>Shipments</option>
                    <option value="manifests" {{ request('module') === 'manifests' ? 'selected' : '' }}>Manifests</option>
                    <option value="users" {{ request('module') === 'users' ? 'selected' : '' }}>Users</option>
                    <option value="warehouses" {{ request('module') === 'warehouses' ? 'selected' : '' }}>Warehouses</option>
                    <option value="documents" {{ request('module') === 'documents' ? 'selected' : '' }}>Documents</option>
                    <option value="settings" {{ request('module') === 'settings' ? 'selected' : '' }}>Settings</option>
                    <option value="auth" {{ request('module') === 'auth' ? 'selected' : '' }}>Auth</option>
                </select>
            </label>

            <!-- Date From -->
            <label style="flex: 1; min-width: 110px; max-width: 130px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Date From</span>
                <input type="date" name="date_from" value="{{ request('date_from') }}" style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 6px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
            </label>

            <!-- Date To -->
            <label style="flex: 1; min-width: 110px; max-width: 130px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Date To</span>
                <input type="date" name="date_to" value="{{ request('date_to') }}" style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 6px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
            </label>

            <!-- Submit & Reset -->
            <div style="display: flex; gap: 5px; align-items: center;">
                <button class="btn btn-primary" type="submit" style="height: 30px; padding: 0 12px; font-size: 0.80rem; font-weight: 600; border-radius: 5px; display: inline-flex; align-items: center; gap: 5px;">
                    <svg style="width: 12px; height: 12px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Filter
                </button>
                <a class="btn" href="{{ route('activity-logs.index') }}" style="height: 30px; padding: 0 10px; font-size: 0.80rem; border-radius: 5px; border: 1px solid var(--color-border); color: var(--color-text); background: var(--color-surface); text-decoration: none; display: inline-flex; align-items: center;">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Section Header & Total Count -->
    <div class="section-head">
        <div>
            <h2>Audit Records</h2>
            <p>{{ number_format($logs->total()) }} activity event(s) recorded</p>
        </div>
    </div>

    <!-- Activity Log Table -->
    <div class="card table-wrap" style="border: 1px solid var(--color-border); border-radius: 8px; overflow: hidden; background: var(--color-surface); box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
        <table style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
            <thead>
            <tr style="background: var(--color-surface-alt); border-bottom: 1px solid var(--color-border); text-align: left;">
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 155px;">Date & Time</th>
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 145px;">User</th>
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 110px; text-align: center;">Module</th>
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 180px; text-align: center;">Action</th>
                <th style="padding: 10px 16px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">Activity Description</th>
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 95px; text-align: center;">Status</th>
                <th style="padding: 10px 14px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted); white-space: nowrap; width: 85px; text-align: center;">Details</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                @php
                    $moduleColors = [
                        'orders'     => ['bg' => '#eef2ff', 'text' => '#4338ca', 'border' => '#c7d2fe'],
                        'projects'   => ['bg' => '#faf5ff', 'text' => '#7e22ce', 'border' => '#e9d5ff'],
                        'shipments'  => ['bg' => '#f0fdfa', 'text' => '#0f766e', 'border' => '#99f6e4'],
                        'manifests'  => ['bg' => '#fffbeb', 'text' => '#b45309', 'border' => '#fde68a'],
                        'users'      => ['bg' => '#f0f9ff', 'text' => '#0369a1', 'border' => '#bae6fd'],
                        'warehouses' => ['bg' => '#ecfdf5', 'text' => '#047857', 'border' => '#a7f3d0'],
                        'documents'  => ['bg' => '#fdf2f8', 'text' => '#be185d', 'border' => '#fbcfe8'],
                        'labels'     => ['bg' => '#f5f3ff', 'text' => '#6d28d9', 'border' => '#ddd6fe'],
                        'settings'   => ['bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1'],
                        'auth'       => ['bg' => '#f8fafc', 'text' => '#334155', 'border' => '#e2e8f0'],
                    ];
                    $mColor = $moduleColors[strtolower($log->module)] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1'];

                    $actionColors = [
                        'import'        => ['bg' => '#e0e7ff', 'text' => '#3730a3'],
                        'create'        => ['bg' => '#dcfce7', 'text' => '#15803d'],
                        'update'        => ['bg' => '#e0f2fe', 'text' => '#0369a1'],
                        'delete'        => ['bg' => '#fee2e2', 'text' => '#b91c1c'],
                        'booking'       => ['bg' => '#ccfbf1', 'text' => '#115e59'],
                        'cancel_booking'=> ['bg' => '#fef2f2', 'text' => '#991b1b'],
                        'cancel'        => ['bg' => '#fef2f2', 'text' => '#991b1b'],
                        'manifest'      => ['bg' => '#fef3c7', 'text' => '#92400e'],
                        'generate'      => ['bg' => '#ede9fe', 'text' => '#5b21b6'],
                        'bulk_generate' => ['bg' => '#ede9fe', 'text' => '#5b21b6'],
                        'login'         => ['bg' => '#f0fdf4', 'text' => '#166534'],
                        'logout'        => ['bg' => '#f3f4f6', 'text' => '#4b5563'],
                        'login_failed'  => ['bg' => '#ffe4e6', 'text' => '#9f1239'],
                    ];
                    $aColor = $actionColors[strtolower($log->action)] ?? ['bg' => '#f3f4f6', 'text' => '#374151'];

                    $userName = optional($log->user)->name ?? 'System';
                @endphp
                <tr style="border-bottom: 1px solid var(--color-border); transition: background 0.15s ease;" onmouseover="this.style.background='var(--color-surface-hover, #f8fafc)'" onmouseout="this.style.background='transparent'">
                    <!-- Timestamp -->
                    <td style="padding: 10px 14px; white-space: nowrap; vertical-align: middle;">
                        <div style="font-weight: 600; color: var(--color-text); font-size: 0.84rem;">
                            {{ $log->created_at ? $log->created_at->format('d M Y') : '—' }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--color-muted); margin-top: 2px;">
                            {{ $log->created_at ? $log->created_at->format('h:i:s A') : '' }}
                            @if($log->created_at)
                                <span style="font-size: 0.70rem; opacity: 0.85;">({{ $log->created_at->diffForHumans(null, true) }})</span>
                            @endif
                        </div>
                    </td>

                    <!-- User -->
                    <td style="padding: 10px 14px; vertical-align: middle;">
                        <div style="display: flex; flex-direction: column; gap: 2px; max-width: 140px;">
                            <div style="font-weight: 600; color: var(--color-text); font-size: 0.84rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;" title="{{ $userName }}">
                                {{ $userName }}
                            </div>
                            @if($log->ip_address)
                                <div style="font-size: 0.72rem; color: var(--color-muted); font-family: monospace; line-height: 1.2;">
                                    {{ $log->ip_address }}
                                </div>
                            @endif
                        </div>
                    </td>

                    <!-- Module -->
                    <td style="padding: 10px 14px; text-align: center; vertical-align: middle;">
                        <span style="display: inline-block; padding: 2.5px 8px; border-radius: 5px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; background: {{ $mColor['bg'] }}; color: {{ $mColor['text'] }}; border: 1px solid {{ $mColor['border'] }};">
                            {{ $log->module }}
                        </span>
                    </td>

                    <!-- Action -->
                    <td style="padding: 10px 14px; text-align: center; vertical-align: middle;">
                        <span style="display: inline-block; padding: 2.5px 8px; border-radius: 5px; font-size: 0.72rem; font-weight: 600; text-transform: capitalize; background: {{ $aColor['bg'] }}; color: {{ $aColor['text'] }};">
                            {{ str_replace('_', ' ', $log->action) }}
                        </span>
                    </td>

                    <!-- Activity Summary -->
                    <td style="padding: 10px 16px; vertical-align: middle;">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span style="font-weight: 500; color: var(--color-text); line-height: 1.45; font-size: 0.84rem; word-break: break-word;">
                                {{ $log->summary }}
                            </span>
                            @if($log->action === 'import' && isset($log->metadata['imported_count']))
                                <span style="display: inline-flex; align-items: center; gap: 3px; padding: 2px 7px; border-radius: 10px; background: #e0e7ff; color: #3730a3; font-size: 0.72rem; font-weight: 700;">
                                    {{ $log->metadata['imported_count'] }} Orders
                                </span>
                            @elseif($log->action === 'delete' && isset($log->metadata['deleted_count']) && (int)$log->metadata['deleted_count'] > 1)
                                <span style="display: inline-flex; align-items: center; gap: 3px; padding: 2px 7px; border-radius: 10px; background: #fee2e2; color: #991b1b; font-size: 0.72rem; font-weight: 700;">
                                    {{ $log->metadata['deleted_count'] }} Orders
                                </span>
                            @endif
                        </div>
                    </td>

                    <!-- Status -->
                    <td style="padding: 10px 14px; text-align: center; vertical-align: middle;">
                        @if($log->status === 'success')
                            <span class="badge badge-success" style="padding: 2.5px 8px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; border-radius: 5px;">Success</span>
                        @else
                            <span class="badge badge-warning" style="padding: 2.5px 8px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; border-radius: 5px; background: #fee2e2; color: #991b1b;">{{ $log->status }}</span>
                        @endif
                    </td>

                    <!-- Details Button -->
                    <td style="padding: 10px 14px; text-align: center; vertical-align: middle;">
                        <button type="button" 
                                class="btn btn-view-log" 
                                onclick="openLogModalById({{ $log->id }})"
                                data-log-id="{{ $log->id }}" 
                                data-username="{{ e($userName) }}" 
                                data-date="{{ $log->created_at ? $log->created_at->format('d M Y, h:i:s A') : '' }}"
                                style="padding: 3px 10px; font-size: 0.76rem; border-radius: 5px; height: 26px; min-height: 26px; margin: 0; border: 1px solid var(--color-border); font-weight: 600; background: var(--color-surface); color: var(--color-text); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
                            <svg style="width: 12px; height: 12px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            View
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 24px 16px;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px;">
                            <svg style="width: 32px; height: 32px; color: var(--color-muted); opacity: 0.6;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                            <span style="font-size: 0.85rem; font-weight: 600; color: var(--color-text);">No activity logs found</span>
                            <span style="font-size: 0.75rem; color: var(--color-muted);">Try adjusting your filter criteria or search query.</span>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 18px; display: flex; justify-content: space-between; align-items: center;">
        <div style="font-size: 0.82rem; color: var(--color-muted);">
            Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ number_format($logs->total()) }} records
        </div>
        <div>
            {{ $logs->links() }}
        </div>
    </div>

    <!-- Enhanced Activity Log Details Modal -->
    <div id="log-details-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.55); align-items: center; justify-content: center; padding: 16px; backdrop-filter: blur(2px);">
        <div style="background: var(--color-surface, #ffffff); border: 1px solid var(--color-border); border-radius: 16px; max-width: 760px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); overflow: hidden; display: flex; flex-direction: column; max-height: 88vh;">
            <!-- Modal Header -->
            <div style="padding: 16px 20px; border-bottom: 1px solid var(--color-border); background: var(--color-surface-subtle, #f8fafc); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: var(--color-primary, #2563eb); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; font-weight: 700;">
                        📋
                    </div>
                    <div>
                        <h3 id="modal-title" style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--color-text);">Activity Audit Details</h3>
                        <p id="modal-subtitle" style="margin: 2px 0 0 0; font-size: 0.78rem; color: var(--color-muted);">Detailed audit trial and state change breakdown</p>
                    </div>
                </div>
                <button type="button" onclick="closeLogModal()" style="cursor: pointer; background: transparent; border: none; padding: 6px; border-radius: 6px; color: var(--color-muted); display: flex; align-items: center; justify-content: center;">
                    <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div style="padding: 20px; overflow-y: auto; max-height: calc(88vh - 130px); display: flex; flex-direction: column; gap: 16px;">
                <!-- Summary Headline Banner -->
                <div style="padding: 14px 16px; background: var(--color-surface-subtle, #f8fafc); border-left: 4px solid var(--color-primary, #2563eb); border-radius: 8px;">
                    <span style="display: block; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; color: var(--color-muted); letter-spacing: 0.04em;">Activity Summary</span>
                    <span id="detail-summary-text" style="font-size: 0.95rem; font-weight: 600; color: var(--color-text); margin-top: 2px; display: block; line-height: 1.4;"></span>
                </div>

                <!-- Basic Details Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; padding: 14px 16px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 10px;">
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Date & Time</span>
                        <span id="detail-date" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-text); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">User / Performed By</span>
                        <span id="detail-user" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-text); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">IP Address</span>
                        <span id="detail-ip" style="display: block; font-size: 0.85rem; font-weight: 600; color: var(--color-text); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Module / Area</span>
                        <span id="detail-module" style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--color-primary, #2563eb); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Action</span>
                        <span id="detail-action" style="display: block; font-size: 0.85rem; font-weight: 600; text-transform: capitalize; color: var(--color-text); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Status</span>
                        <span id="detail-status" style="display: inline-block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-top: 2px;">-</span>
                    </div>
                    <div id="detail-shipping-status-wrap" style="display: none;">
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Shipping Status</span>
                        <span id="detail-shipping-status" style="display: inline-block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-top: 2px;">-</span>
                    </div>
                    <div id="detail-courier-awb-wrap" style="display: none;">
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Courier & AWB</span>
                        <div id="detail-courier-awb" style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 2px; font-size: 0.85rem; font-weight: 600; color: var(--color-text);">-</div>
                    </div>
                </div>

                <!-- CSV Batch Import Specific Card (Hidden by default) -->
                <div id="detail-import-section" style="display: none; flex-direction: column; gap: 10px; padding: 16px; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #3730a3; letter-spacing: 0.04em;">CSV Import Details</span>
                        <span id="detail-import-count-badge" style="padding: 2px 8px; border-radius: 10px; background: #4338ca; color: #ffffff; font-size: 0.74rem; font-weight: 700;">0 Orders</span>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <span style="font-size: 0.7rem; color: #6366f1; font-weight: 600; text-transform: uppercase;">File Name:</span>
                            <div id="detail-import-file" style="font-size: 0.86rem; font-weight: 600; color: #1e1b4b; font-family: monospace;">-</div>
                        </div>
                        <div>
                            <span style="font-size: 0.7rem; color: #6366f1; font-weight: 600; text-transform: uppercase;">Target Project:</span>
                            <div id="detail-import-project" style="font-size: 0.86rem; font-weight: 600; color: #1e1b4b;">-</div>
                        </div>
                    </div>
                    <div id="detail-import-samples-wrap" style="display: none; flex-direction: column; gap: 4px; margin-top: 4px;">
                        <span style="font-size: 0.7rem; color: #6366f1; font-weight: 600; text-transform: uppercase;">Sample Imported Order Numbers:</span>
                        <div id="detail-import-samples" style="display: flex; gap: 6px; flex-wrap: wrap;"></div>
                    </div>
                </div>

                <!-- Bulk Delete Specific Card (Hidden by default) -->
                <div id="detail-delete-section" style="display: none; flex-direction: column; gap: 10px; padding: 16px; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #9f1239; letter-spacing: 0.04em;">Bulk Deletion Details</span>
                        <span id="detail-delete-count-badge" style="padding: 2px 8px; border-radius: 10px; background: #e11d48; color: #ffffff; font-size: 0.74rem; font-weight: 700;">0 Orders Deleted</span>
                    </div>
                    <div id="detail-delete-samples-wrap" style="display: none; flex-direction: column; gap: 4px; margin-top: 4px;">
                        <span style="font-size: 0.7rem; color: #be123c; font-weight: 600; text-transform: uppercase;">Deleted Order Numbers:</span>
                        <div id="detail-delete-samples" style="display: flex; gap: 6px; flex-wrap: wrap;"></div>
                    </div>
                </div>

                <!-- Lost Shipment Specific Card (Hidden by default) -->
                <div id="detail-lost-section" style="display: none; flex-direction: column; gap: 10px; padding: 14px 16px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #c2410c; letter-spacing: 0.04em; display: flex; align-items: center; gap: 6px;">
                            <span>⚠️</span> Lost / Transit Exception Audit
                        </span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px;">
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #9a3412; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Exception Reason</span>
                            <span id="detail-lost-reason" style="display: block; font-size: 0.85rem; font-weight: 600; color: #431407; margin-top: 2px;">-</span>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #9a3412; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Dispatched Courier</span>
                            <span id="detail-lost-courier" style="display: block; font-size: 0.85rem; font-weight: 600; color: #431407; margin-top: 2px;">-</span>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #9a3412; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Previous AWB No.</span>
                            <div style="margin-top: 2px;">
                                <span id="detail-lost-awb" style="display: inline-block; font-family: monospace; font-size: 0.80rem; font-weight: 600; background: #ffedd5; color: #9a3412; padding: 1.5px 6px; border-radius: 4px; border: 1px solid #fed7aa;">-</span>
                            </div>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #9a3412; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Retained Shipping Cost</span>
                            <span id="detail-lost-cost" style="display: block; font-size: 0.85rem; font-weight: 700; color: #15803d; margin-top: 2px;">₹0.00</span>
                        </div>
                    </div>
                    <div id="detail-lost-note-wrap" style="display: none; flex-direction: column; gap: 3px; padding-top: 8px; border-top: 1px dashed #fed7aa;">
                        <span style="font-size: 0.68rem; color: #9a3412; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Staff Remarks / Note:</span>
                        <div id="detail-lost-note" style="font-size: 0.82rem; color: #431407; background: #ffffff; padding: 6px 10px; border-radius: 6px; border: 1px solid #fed7aa; line-height: 1.4;"></div>
                    </div>
                </div>

                <!-- Target Entity Card with Direct Navigation Link -->
                <div id="detail-target-section" style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 10px; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; flex-direction: column; gap: 3px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;" id="detail-identifier-label">Target Record</span>
                            <span id="detail-target-id-badge" style="font-size: 0.72rem; font-weight: 700; padding: 1px 7px; border-radius: 4px; background: var(--color-surface-subtle, #f1f5f9); color: var(--color-brand, #2563eb); border: 1px solid var(--color-border); display: none;"></span>
                        </div>
                        <span id="detail-identifier" style="font-size: 0.98rem; font-weight: 700; color: var(--color-text);">-</span>
                        <div id="detail-target-subtext" style="font-size: 0.78rem; color: var(--color-muted); display: none;"></div>
                    </div>
                    <div>
                        <a id="detail-target-link" href="#" class="btn btn-primary" style="display: none; align-items: center; gap: 6px; padding: 6px 14px; font-size: 0.82rem; font-weight: 600; text-decoration: none; border-radius: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                            <span id="detail-target-link-text">View Record</span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                        </a>
                    </div>
                </div>

                <!-- Shipment Booking Specific Card (Hidden by default) -->
                <div id="detail-booking-section" style="display: none; flex-direction: column; gap: 12px; padding: 14px 16px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #166534; letter-spacing: 0.04em; display: flex; align-items: center; gap: 6px;">
                            <span>📦</span> Shipment Booking Details
                        </span>
                        <span id="detail-booking-type-badge" style="padding: 2.5px 9px; border-radius: 6px; background: #16a34a; color: #ffffff; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Manual Booking</span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px;">
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #15803d; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Courier Partner</span>
                            <span id="detail-booking-courier" style="display: block; font-size: 0.88rem; font-weight: 700; color: #14532d; margin-top: 2px;">-</span>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #15803d; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">AWB / Tracking No.</span>
                            <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap;">
                                <span id="detail-booking-awb" style="display: inline-block; font-family: monospace; font-size: 0.82rem; font-weight: 700; background: #dcfce7; color: #166534; padding: 2px 7px; border-radius: 4px; border: 1px solid #bbf7d0;">-</span>
                                <a id="detail-booking-track-link" href="#" target="_blank" rel="noopener noreferrer" style="display: none; align-items: center; gap: 3px; font-size: 0.72rem; font-weight: 700; color: #15803d; text-decoration: none; background: #ffffff; padding: 1.5px 6px; border-radius: 4px; border: 1px solid #86efac;">
                                    <span>Track</span>
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                                </a>
                            </div>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #15803d; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Shipping Cost</span>
                            <span id="detail-booking-cost" style="display: block; font-size: 0.88rem; font-weight: 700; color: #14532d; margin-top: 2px;">₹0.00</span>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #15803d; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Package / Weight</span>
                            <span id="detail-booking-package" style="display: block; font-size: 0.82rem; font-weight: 600; color: #14532d; margin-top: 2px;">-</span>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.68rem; color: #15803d; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em;">Fulfillment Status</span>
                            <div style="margin-top: 2px;">
                                <span id="detail-booking-status-pill" style="display: inline-block; padding: 2px 7px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; background: #dcfce7; color: #15803d; border: 1px solid #86efac; text-transform: uppercase;">BOOKED</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Field-by-Field Diff Section (Updations & Changes only) -->
                <div id="detail-changes-section" style="display: none; flex-direction: column; gap: 6px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">
                            Field Changes (Before ➔ After)
                        </span>
                        <span id="detail-changes-count" style="font-size: 0.68rem; color: var(--color-muted); font-weight: 600;"></span>
                    </div>

                    <div id="detail-diff-table" style="background: var(--color-surface, #ffffff); border: 1px solid var(--color-border); border-radius: 8px; overflow-x: auto; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);">
                        <!-- Dynamically populated field comparison rows in a single box -->
                    </div>
                </div>

                <!-- Raw Metadata / Remarks Section -->
                <div id="detail-metadata-section" style="display: none; flex-direction: column; gap: 5px; padding: 8px 12px; background: var(--color-surface-subtle, #f8fafc); border: 1px solid var(--color-border); border-radius: 8px;">
                    <span style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Additional Metadata / Remarks</span>
                    <div id="detail-metadata-content" style="font-size: 0.78rem; color: var(--color-text);"></div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="padding: 14px 20px; border-top: 1px solid var(--color-border); background: var(--color-surface-subtle, #f8fafc); display: flex; justify-content: flex-end;">
                <button type="button" onclick="closeLogModal()" class="btn btn-primary" style="padding: 7px 20px; font-size: 0.88rem; font-weight: 600; cursor: pointer; border-radius: 8px;">Close</button>
            </div>
        </div>
    </div>

    @php
        $logsCollectionMap = [];
        foreach ($logs as $l) {
            $logArr = $l->toArray();
            $logArr['user_name'] = optional($l->user)->name ?? 'System';
            $logArr['formatted_date'] = $l->created_at ? $l->created_at->format('d M Y, h:i:s A') : '';
            $logsCollectionMap[$l->id] = $logArr;
        }
    @endphp

    <script>
        window.activityLogsData = @json($logsCollectionMap);

        function escapeHtml(str) {
            if (typeof str !== 'string') return str;
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function formatFieldLabel(key) {
            if (typeof key !== 'string') return String(key);
            if (key.startsWith('production.')) {
                const sub = key.replace('production.', '').replace(/_/g, ' ');
                return sub.replace(/\b\w/g, l => l.toUpperCase()) + ' (Production)';
            }
            if (key.startsWith('test.')) {
                const sub = key.replace('test.', '').replace(/_/g, ' ');
                return sub.replace(/\b\w/g, l => l.toUpperCase()) + ' (Test)';
            }
            if (key === 'is_active') {
                return 'Is Active';
            }
            if (key === 'active_environment') {
                return 'Active Environment';
            }
            return String(key).replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        }

        function tryParseJson(v) {
            if (typeof v === 'string') {
                const trimmed = v.trim();
                if ((trimmed.startsWith('[') && trimmed.endsWith(']')) || (trimmed.startsWith('{') && trimmed.endsWith('}'))) {
                    try {
                        const parsed = JSON.parse(trimmed);
                        if (parsed !== null && typeof parsed === 'object') {
                            return parsed;
                        }
                    } catch (e) {}
                }
            }
            return v;
        }

        function normalizeValue(obj) {
            obj = tryParseJson(obj);
            if (obj === null || obj === undefined) return null;
            if (Array.isArray(obj)) return obj.map(normalizeValue);
            if (typeof obj === 'object') {
                const sorted = {};
                Object.keys(obj).sort().forEach(k => { sorted[k] = normalizeValue(obj[k]); });
                return sorted;
            }
            return obj;
        }

        function isDifferent(v1, v2) {
            if (v1 === undefined && v2 === undefined) return false;
            if (v1 === undefined || v2 === undefined) return true;
            return JSON.stringify(normalizeValue(v1)) !== JSON.stringify(normalizeValue(v2));
        }

        function getCategoryBadge(cat) {
            if (!cat) return '';
            const catLower = String(cat).toLowerCase().trim();
            const catMap = {
                'master_box_type': { bg: '#e0e7ff', text: '#3730a3', border: '#c7d2fe', label: 'Master Box' },
                'sub_box_type': { bg: '#e0f2fe', text: '#0369a1', border: '#bae6fd', label: 'Sub Box' },
                'plants_name': { bg: '#dcfce7', text: '#15803d', border: '#bbf7d0', label: 'Plant' },
                'pot_type': { bg: '#fef3c7', text: '#92400e', border: '#fde68a', label: 'Pot' },
                'brandings': { bg: '#f3e8ff', text: '#6b21a8', border: '#e9d5ff', label: 'Branding' },
                'other': { bg: '#f1f5f9', text: '#475569', border: '#cbd5e1', label: 'Other' },
            };
            const c = catMap[catLower] || { bg: '#f1f5f9', text: '#475569', border: '#cbd5e1', label: cat.replace(/_/g, ' ') };
            return `<span style="font-size: 0.68rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.02em; background: ${c.bg}; color: ${c.text}; border: 1px solid ${c.border}; padding: 1.5px 6px; border-radius: 4px; display: inline-flex; align-items: center; white-space: nowrap;">${escapeHtml(c.label)}</span>`;
        }

        function formatFieldValue(val, key) {
            val = tryParseJson(val);

            if (val === null || val === undefined || val === '') {
                return '<span style="color: #94a3b8; font-style: italic; font-size: 0.75rem; font-weight: 400;">(empty)</span>';
            }
            if (val === '[HIDDEN]') {
                return '<span style="font-family: monospace; font-size: 0.72rem; background: #f1f5f9; padding: 1px 5px; border-radius: 3px; color: #64748b; font-weight: 600; border: 1px solid #e2e8f0;">••••••••</span>';
            }
            if (typeof val === 'boolean') {
                return val 
                    ? '<span style="display: inline-flex; align-items: center; gap: 3px; font-weight: 700; color: #16a34a; font-size: 0.76rem;">Yes</span>' 
                    : '<span style="display: inline-flex; align-items: center; gap: 3px; font-weight: 700; color: #dc2626; font-size: 0.76rem;">No</span>';
            }

            if (Array.isArray(val)) {
                if (val.length === 0) return '<span style="color: #94a3b8; font-style: italic; font-size: 0.75rem; font-weight: 400;">(empty list)</span>';

                const isRequirements = key === 'project_requirements' || key === 'plant_items' || key === 'items' || (val.length > 0 && typeof tryParseJson(val[0]) === 'object' && tryParseJson(val[0]) !== null && (tryParseJson(val[0]).name || tryParseJson(val[0]).category || tryParseJson(val[0]).product_name));

                if (isRequirements) {
                    return '<div style="display: flex; flex-direction: column; gap: 3px; width: 100%;">' + val.map((item, idx) => {
                        item = tryParseJson(item);
                        if (typeof item === 'object' && item !== null) {
                            const name = item.name || item.product_name || item.title || 'Item #' + (idx + 1);
                            const qty = item.quantity !== undefined ? item.quantity : (item.qty !== undefined ? item.qty : null);
                            const cat = item.category || null;
                            const price = item.unit_price !== undefined ? item.unit_price : (item.price !== undefined ? item.price : null);

                            return `
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 3px 6px; border-radius: 4px; background: rgba(255, 255, 255, 0.8); border: 1px solid rgba(0, 0, 0, 0.06); font-size: 0.75rem;">
                                    <div style="display: flex; align-items: center; gap: 5px; min-width: 0; flex-wrap: wrap;">
                                        <span style="color: #64748b; font-size: 0.65rem; font-weight: 700;">•</span>
                                        <span style="font-weight: 600; color: #1e293b;" title="${escapeHtml(name)}">${escapeHtml(name)}</span>
                                        ${cat ? getCategoryBadge(cat) : ''}
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 4px; flex-shrink: 0;">
                                        ${qty !== null ? `<span style="font-size: 0.68rem; font-weight: 700; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 0.5px 5px; border-radius: 3px; white-space: nowrap;">${qty} Qty</span>` : ''}
                                        ${price !== null ? `<span style="font-size: 0.68rem; color: #64748b; font-weight: 600;">₹${price}</span>` : ''}
                                    </div>
                                </div>
                            `;
                        }
                        return `<div style="font-size: 0.75rem; padding: 1px 0;">• ${escapeHtml(String(item))}</div>`;
                    }).join('') + '</div>';
                }

                // General array of strings/numbers/objects
                return '<div style="display: flex; flex-direction: column; gap: 2px; width: 100%;">' + val.map(v => {
                    v = tryParseJson(v);
                    if (typeof v === 'object' && v !== null) {
                        return `<div style="font-size: 0.72rem; font-family: monospace; background: rgba(255,255,255,0.7); padding: 2px 5px; border-radius: 3px; border: 1px solid rgba(0,0,0,0.06);">${escapeHtml(JSON.stringify(v))}</div>`;
                    }
                    return `<div style="font-size: 0.75rem;">• ${escapeHtml(String(v))}</div>`;
                }).join('') + '</div>';
            }

            if (typeof val === 'object' && val !== null) {
                return '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 3px; width: 100%;">' + 
                    Object.entries(val).map(([k, v]) => `
                        <div style="padding: 2px 5px; border-radius: 3px; background: rgba(255,255,255,0.8); border: 1px solid rgba(0,0,0,0.06); font-size: 0.72rem;">
                            <span style="font-weight: 700; color: #64748b; font-size: 0.65rem; text-transform: uppercase;">${escapeHtml(formatFieldLabel(k))}:</span>
                            <span style="font-weight: 600; color: #1e293b; margin-left: 2px;">${escapeHtml(String(v))}</span>
                        </div>
                    `).join('') + '</div>';
            }

            const str = String(val);
            if (key && key.includes('status')) {
                const statusColors = {
                    'booked': '#0ea5e9', 'confirmed': '#10b981', 'pending': '#f59e0b',
                    'cancelled': '#ef4444', 'manifested': '#8b5cf6', 'delivered': '#10b981',
                    'in_transit': '#06b6d4', 'ofd': '#f97316', 'ndr': '#e11d48', 'rto': '#dc2626'
                };
                const color = statusColors[str.toLowerCase()] || '#64748b';
                return `<span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; background: ${color}20; color: ${color}; border: 1px solid ${color}40;">${escapeHtml(str.replace(/_/g, ' '))}</span>`;
            }

            return `<span style="word-break: break-word; font-size: 0.78rem;">${escapeHtml(str)}</span>`;
        }

        function cleanSummaryText(summary) {
            if (!summary || typeof summary !== 'string') return summary || 'No summary available.';
            if (summary.includes('{"') || summary.includes('{\\"') || summary.toLowerCase().includes('awb response') || summary.toLowerCase().includes('raw_response')) {
                if (summary.toLowerCase().includes('awb response') || summary.toLowerCase().includes('raw_response')) {
                    return summary.replace(/:\s*changed\s*(?:Awb|Raw)\s*Response.*/i, ' • Updated courier tracking response');
                }
                const cleaned = summary.replace(/\s*from\s*'[^']*'\s*to\s*'\{.*\}'/s, '').replace(/\s*to\s*'\{.*\}'/s, '');
                if (cleaned && cleaned !== summary) {
                    return cleaned.trim();
                }
                if (summary.length > 100) {
                    const pos = summary.indexOf('{');
                    if (pos > 10) {
                        return summary.substring(0, pos).replace(/[:'\s]+$/, '') + ' (Data updated)';
                    }
                }
            }
            return summary;
        }

        window.openLogModalById = function(id, userName, formattedDate) {
            try {
                const dataStore = window.activityLogsData || {};
                const log = dataStore[id] || dataStore[String(id)] || null;
                if (!log) {
                    console.error('Activity log not found for ID:', id);
                    return;
                }
                const btn = document.querySelector(`.btn-view-log[data-log-id="${id}"]`);
                const uName = userName || (btn ? btn.getAttribute('data-username') : null) || log.user_name || (log.user ? log.user.name : 'System');
                const fDate = formattedDate || (btn ? btn.getAttribute('data-date') : null) || log.formatted_date || (log.created_at ? log.created_at : '—');
                window.openLogModal(log, uName, fDate);
            } catch (err) {
                console.error('Failed to open activity log modal by ID:', err);
            }
        };

        window.openLogModal = function(log, userName, formattedDate) {
            try {
                if (!log) return;

                const dateEl = document.getElementById('detail-date');
                if (dateEl) dateEl.textContent = formattedDate || log.formatted_date || log.created_at || '—';

                const userEl = document.getElementById('detail-user');
                if (userEl) userEl.textContent = userName || log.user_name || (log.user ? log.user.name : 'System');

                const ipEl = document.getElementById('detail-ip');
                if (ipEl) ipEl.textContent = log.ip_address || '—';

                const modEl = document.getElementById('detail-module');
                if (modEl) modEl.textContent = (log.module || '-').toUpperCase();

                const actEl = document.getElementById('detail-action');
                if (actEl) actEl.textContent = (log.action || '-').replace(/_/g, ' ');

                const sumEl = document.getElementById('detail-summary-text');
                if (sumEl) sumEl.textContent = cleanSummaryText(log.summary);

                // Status Badge
                const statusBadge = document.getElementById('detail-status');
                if (statusBadge) {
                    statusBadge.className = 'badge';
                    if (log.status === 'success') {
                        statusBadge.textContent = 'SUCCESS';
                        statusBadge.style.background = '#dcfce7';
                        statusBadge.style.color = '#15803d';
                    } else {
                        statusBadge.textContent = (log.status || 'FAILED').toUpperCase();
                        statusBadge.style.background = '#fee2e2';
                        statusBadge.style.color = '#991b1b';
                    }
                }

                const mod = (log.module || '').toLowerCase();
                const action = (log.action || '').toLowerCase();

                let meta = log.metadata || {};
                if (typeof meta === 'string') {
                    try { meta = JSON.parse(meta); } catch (e) { meta = {}; }
                }
                if (typeof meta !== 'object' || meta === null) meta = {};

                let prev = log.previous_value || {};
                if (typeof prev === 'string') {
                    try { prev = JSON.parse(prev); } catch (e) { prev = {}; }
                }
                if (typeof prev !== 'object' || prev === null) prev = {};

                let next = log.new_value || {};
                if (typeof next === 'string') {
                    try { next = JSON.parse(next); } catch (e) { next = {}; }
                }
                if (typeof next !== 'object' || next === null) next = {};

                // Shipping Status Badge (rendered directly after Status)
                const shippingStatusWrap = document.getElementById('detail-shipping-status-wrap');
                const shippingStatusBadge = document.getElementById('detail-shipping-status');
                
                let shipStatus = meta.shipment_status || next.shipment_status || prev.shipment_status || null;
                if (!shipStatus && (mod === 'shipments' || action === 'booking' || action === 'manifest' || action === 'cancel_booking' || action === 'cancel' || action === 'mark_shipment_lost')) {
                    shipStatus = meta.status || next.status || prev.status || null;
                }
                if (action === 'mark_shipment_lost' || action === 'lost') {
                    shipStatus = 'lost';
                } else if (!shipStatus) {
                    if (action === 'booking') shipStatus = 'booked';
                    else if (action === 'manifest') shipStatus = 'manifested';
                    else if (action === 'cancel_booking' || action === 'cancel') shipStatus = 'cancelled';
                }

                if (shippingStatusWrap && shippingStatusBadge) {
                    if (shipStatus) {
                        shippingStatusWrap.style.display = 'block';
                        const sStr = String(shipStatus).toLowerCase();
                        const shipStatusStyles = {
                            'booked': { bg: '#e0f2fe', text: '#0369a1', border: '#bae6fd' },
                            'manifested': { bg: '#fef3c7', text: '#92400e', border: '#fde68a' },
                            'in_transit': { bg: '#ecfeff', text: '#0e7490', border: '#a5f3fc' },
                            'out_for_delivery': { bg: '#eef2ff', text: '#4338ca', border: '#c7d2fe' },
                            'delivered': { bg: '#dcfce7', text: '#15803d', border: '#86efac' },
                            'cancelled': { bg: '#fee2e2', text: '#991b1b', border: '#fecdd3' },
                            'lost': { bg: '#fee2e2', text: '#991b1b', border: '#fecdd3' },
                            'pending': { bg: '#f1f5f9', text: '#475569', border: '#cbd5e1' },
                            'not_booked': { bg: '#f1f5f9', text: '#475569', border: '#cbd5e1' },
                        };
                        const style = shipStatusStyles[sStr] || { bg: '#f1f5f9', text: '#475569', border: '#cbd5e1' };
                        shippingStatusBadge.textContent = String(shipStatus).replace(/_/g, ' ').toUpperCase();
                        shippingStatusBadge.style.background = style.bg;
                        shippingStatusBadge.style.color = style.text;
                        shippingStatusBadge.style.border = `1px solid ${style.border}`;
                        shippingStatusBadge.style.padding = '2.5px 8px';
                        shippingStatusBadge.style.borderRadius = '5px';
                    } else {
                        shippingStatusWrap.style.display = 'none';
                    }
                }

                // Courier Name with AWB (rendered after Shipping Status)
                const courierAwbWrap = document.getElementById('detail-courier-awb-wrap');
                const courierAwbText = document.getElementById('detail-courier-awb');
                const courierName = meta.courier_name || next.courier_name || prev.courier_name || meta.courier || next.courier || prev.courier || meta.previous_courier || '';
                const awbNumber = meta.awb_number || next.awb_number || prev.awb_number || meta.tracking_number || next.tracking_number || prev.tracking_number || meta.previous_awb || '';

                if (courierAwbWrap && courierAwbText) {
                    if (courierName || awbNumber) {
                        courierAwbWrap.style.display = 'block';
                        let courierHtml = '';
                        if (courierName) {
                            courierHtml += `<span style="font-weight: 700; color: var(--color-text); font-size: 0.84rem;">${escapeHtml(courierName)}</span>`;
                        }
                        if (awbNumber) {
                            if (courierName) courierHtml += ' ';
                            courierHtml += `<span style="font-family: monospace; font-size: 0.80rem; background: var(--color-surface-subtle, #f1f5f9); padding: 1.5px 6px; border-radius: 4px; border: 1px solid var(--color-border); color: var(--color-brand, #2563eb); font-weight: 600;">${escapeHtml(awbNumber)}</span>`;
                        }
                        courierAwbText.innerHTML = courierHtml;
                    } else {
                        courierAwbWrap.style.display = 'none';
                    }
                }

                // Target Entity Resolution
                const identifierLabel = document.getElementById('detail-identifier-label');
                const identifierValue = document.getElementById('detail-identifier');
                const targetIdBadge = document.getElementById('detail-target-id-badge');
                const targetSubtext = document.getElementById('detail-target-subtext');
                const targetLink = document.getElementById('detail-target-link');
                const targetLinkText = document.getElementById('detail-target-link-text');

                let label = 'Target Record';
                if (mod === 'orders') label = 'Order';
                else if (mod === 'projects') label = 'Project';
                else if (mod === 'users') label = 'User';
                else if (mod === 'manifests') label = 'Manifest';
                else if (mod === 'warehouses') label = 'Warehouse';
                else if (mod === 'shipments') label = 'Shipment';
                else if (mod === 'settings') {
                    label = (meta.courier_name || (log.record_identifier && log.record_identifier.startsWith('Courier:'))) ? 'Courier Partner' : 'Setting Key';
                }
                else if (mod === 'labels') label = 'Label / Order';

                if (identifierLabel) identifierLabel.textContent = label;
                if (identifierValue) identifierValue.textContent = log.record_identifier || '—';

                // Resolve Entity ID
                const targetId = meta.record_id || meta.id || meta.project_id || meta.order_id || next.id || prev.id || (Array.isArray(next.order_ids) && next.order_ids[0] ? next.order_ids[0] : null) || null;

                if (targetIdBadge) {
                    if (targetId) {
                        targetIdBadge.style.display = 'inline-block';
                        targetIdBadge.textContent = (mod === 'projects' ? 'Project ID: #' : (mod === 'orders' || mod === 'labels' || mod === 'shipments' ? 'Order ID: #' : 'ID: #')) + targetId;
                    } else {
                        targetIdBadge.style.display = 'none';
                    }
                }

                // Direct Navigation Link Resolution
                if (targetLink && targetLinkText) {
                    if (mod === 'projects' && targetId) {
                        targetLink.href = `/projects/${targetId}`;
                        targetLinkText.textContent = 'View Project';
                        targetLink.style.display = 'inline-flex';
                        const code = meta.code || next.code || prev.code || '';
                        const client = next.client_name || prev.client_name || '';
                        if (targetSubtext) {
                            if (code || client) {
                                targetSubtext.style.display = 'block';
                                targetSubtext.textContent = [code ? 'Code: ' + code : '', client ? 'Client: ' + client : ''].filter(Boolean).join(' • ');
                            } else {
                                targetSubtext.style.display = 'none';
                            }
                        }
                    } else if ((mod === 'orders' || mod === 'labels') && targetId) {
                        targetLink.href = `/orders/${targetId}`;
                        targetLinkText.textContent = 'View Order';
                        targetLink.style.display = 'inline-flex';
                        const cust = next.customer_name || prev.customer_name || '';
                        const phone = next.customer_phone || prev.customer_phone || '';
                        if (targetSubtext) {
                            if (cust || phone) {
                                targetSubtext.style.display = 'block';
                                targetSubtext.textContent = [cust ? 'Customer: ' + cust : '', phone ? 'Phone: ' + phone : ''].filter(Boolean).join(' • ');
                            } else {
                                targetSubtext.style.display = 'none';
                            }
                        }
                    } else if (mod === 'shipments' && (meta.order_id || targetId)) {
                        const ordId = meta.order_id || targetId;
                        targetLink.href = `/orders/${ordId}`;
                        targetLinkText.textContent = 'View Order';
                        targetLink.style.display = 'inline-flex';
                        if (targetSubtext) {
                            const awb = meta.awb_number || meta.tracking_number || next.tracking_number || prev.tracking_number || '';
                            const cour = meta.courier_name || next.courier_name || prev.courier_name || '';
                            if (awb || cour) {
                                targetSubtext.style.display = 'block';
                                targetSubtext.textContent = [cour ? 'Courier: ' + cour : '', awb ? 'AWB: ' + awb : ''].filter(Boolean).join(' • ');
                            } else {
                                targetSubtext.style.display = 'none';
                            }
                        }
                    } else if (mod === 'manifests' && targetId) {
                        targetLink.href = `/manifest/${targetId}`;
                        targetLinkText.textContent = 'View Manifest';
                        targetLink.style.display = 'inline-flex';
                        if (targetSubtext) targetSubtext.style.display = 'none';
                    } else if (mod === 'users' && targetId) {
                        targetLink.href = `/users/${targetId}/edit`;
                        targetLinkText.textContent = 'View User';
                        targetLink.style.display = 'inline-flex';
                        if (targetSubtext) targetSubtext.style.display = 'none';
                    } else if (mod === 'warehouses') {
                        targetLink.href = `/courier-settings`;
                        targetLinkText.textContent = 'View Warehouses';
                        targetLink.style.display = 'inline-flex';
                        if (targetSubtext) targetSubtext.style.display = 'none';
                    } else if (mod === 'settings') {
                        targetLink.href = `/courier-settings`;
                        targetLinkText.textContent = 'View Courier Settings';
                        targetLink.style.display = 'inline-flex';
                        if (targetSubtext) {
                            if (meta.courier_name) {
                                targetSubtext.style.display = 'block';
                                targetSubtext.textContent = 'Partner: ' + meta.courier_name;
                            } else {
                                targetSubtext.style.display = 'none';
                            }
                        }
                    } else {
                        targetLink.style.display = 'none';
                        if (targetSubtext) targetSubtext.style.display = 'none';
                    }
                }

                // CSV Batch Import Section
                const importSection = document.getElementById('detail-import-section');
                if (importSection) {
                    if (log.action === 'import' && meta && meta.imported_count) {
                        importSection.style.display = 'flex';
                        const badge = document.getElementById('detail-import-count-badge');
                        if (badge) badge.textContent = meta.imported_count + ' Orders Imported';
                        const fileEl = document.getElementById('detail-import-file');
                        if (fileEl) fileEl.textContent = meta.file_name || 'CSV File';
                        const projEl = document.getElementById('detail-import-project');
                        if (projEl) projEl.textContent = meta.project_name || 'Project #' + (meta.project_id || '-');

                        const sampleWrap = document.getElementById('detail-import-samples-wrap');
                        const sampleContainer = document.getElementById('detail-import-samples');
                        if (sampleContainer && sampleWrap) {
                            sampleContainer.innerHTML = '';
                            if (meta.order_numbers && Array.isArray(meta.order_numbers) && meta.order_numbers.length > 0) {
                                sampleWrap.style.display = 'flex';
                                meta.order_numbers.forEach(num => {
                                    const pill = document.createElement('span');
                                    pill.style.padding = '2px 8px';
                                    pill.style.borderRadius = '6px';
                                    pill.style.background = '#ffffff';
                                    pill.style.border = '1px solid #c7d2fe';
                                    pill.style.color = '#3730a3';
                                    pill.style.fontSize = '0.75rem';
                                    pill.style.fontWeight = '600';
                                    pill.textContent = num;
                                    sampleContainer.appendChild(pill);
                                });
                                if (meta.imported_count > meta.order_numbers.length) {
                                    const morePill = document.createElement('span');
                                    morePill.style.fontSize = '0.75rem';
                                    morePill.style.color = '#6366f1';
                                    morePill.style.fontWeight = '600';
                                    morePill.style.alignSelf = 'center';
                                    morePill.textContent = `+ ${meta.imported_count - meta.order_numbers.length} more`;
                                    sampleContainer.appendChild(morePill);
                                }
                            } else {
                                sampleWrap.style.display = 'none';
                            }
                        }
                    } else {
                        importSection.style.display = 'none';
                    }
                }

                // Bulk Delete Section
                const deleteSection = document.getElementById('detail-delete-section');
                if (deleteSection) {
                    if (log.action === 'delete' && meta && meta.deleted_count && Number(meta.deleted_count) > 1) {
                        deleteSection.style.display = 'flex';
                        const delBadge = document.getElementById('detail-delete-count-badge');
                        if (delBadge) delBadge.textContent = meta.deleted_count + ' Orders Deleted';

                        const deleteSamplesWrap = document.getElementById('detail-delete-samples-wrap');
                        const deleteSamplesContainer = document.getElementById('detail-delete-samples');
                        if (deleteSamplesContainer && deleteSamplesWrap) {
                            deleteSamplesContainer.innerHTML = '';
                            if (meta.order_numbers && Array.isArray(meta.order_numbers) && meta.order_numbers.length > 0) {
                                deleteSamplesWrap.style.display = 'flex';
                                meta.order_numbers.forEach(num => {
                                    const pill = document.createElement('span');
                                    pill.style.padding = '2px 8px';
                                    pill.style.borderRadius = '6px';
                                    pill.style.background = '#ffffff';
                                    pill.style.border = '1px solid #fecdd3';
                                    pill.style.color = '#9f1239';
                                    pill.style.fontSize = '0.75rem';
                                    pill.style.fontWeight = '600';
                                    pill.textContent = num;
                                    deleteSamplesContainer.appendChild(pill);
                                });
                                if (meta.deleted_count > meta.order_numbers.length) {
                                    const morePill = document.createElement('span');
                                    morePill.style.fontSize = '0.75rem';
                                    morePill.style.color = '#e11d48';
                                    morePill.style.fontWeight = '600';
                                    morePill.style.alignSelf = 'center';
                                    morePill.textContent = `+ ${meta.deleted_count - meta.order_numbers.length} more`;
                                    deleteSamplesContainer.appendChild(morePill);
                                }
                            } else {
                                deleteSamplesWrap.style.display = 'none';
                            }
                        }
                    } else {
                        deleteSection.style.display = 'none';
                    }
                }

                // Lost Shipment Section
                const lostSection = document.getElementById('detail-lost-section');
                const isLostAction = action === 'mark_shipment_lost' || action === 'lost' || Boolean(meta.lost_reason);
                if (lostSection) {
                    if (isLostAction && (meta.reason || meta.lost_reason || meta.courier_name || meta.awb_number || meta.previous_courier || meta.previous_awb)) {
                        lostSection.style.display = 'flex';
                        const reasonText = meta.reason || meta.lost_reason || 'Lost in Transit';
                        const courierText = meta.courier_name || meta.previous_courier || meta.courier || prev.courier_name || 'N/A';
                        const awbText = meta.awb_number || meta.previous_awb || meta.tracking_number || meta.awb || prev.awb_number || 'N/A';
                        const costText = meta.shipping_cost_retained || (meta.previous_shipping_cost ? '₹' + Number(meta.previous_shipping_cost).toFixed(2) : (prev.shipping_cost ? '₹' + Number(prev.shipping_cost).toFixed(2) : '₹0.00'));
                        const userNote = meta.user_note || meta.note || '';

                        const lostReason = document.getElementById('detail-lost-reason');
                        if (lostReason) lostReason.textContent = reasonText;

                        const lostCourier = document.getElementById('detail-lost-courier');
                        if (lostCourier) lostCourier.textContent = courierText;

                        const lostAwb = document.getElementById('detail-lost-awb');
                        if (lostAwb) lostAwb.textContent = awbText;

                        const lostCost = document.getElementById('detail-lost-cost');
                        if (lostCost) lostCost.textContent = costText;

                        const noteWrap = document.getElementById('detail-lost-note-wrap');
                        const noteEl = document.getElementById('detail-lost-note');
                        if (noteWrap && noteEl) {
                            if (userNote && userNote !== 'None' && userNote.trim() !== '') {
                                noteWrap.style.display = 'flex';
                                noteEl.textContent = userNote;
                            } else {
                                noteWrap.style.display = 'none';
                            }
                        }
                    } else {
                        lostSection.style.display = 'none';
                    }
                }

                // Shipment Booking Section
                const bookingSection = document.getElementById('detail-booking-section');
                const isBookingAction = action === 'manual_booking' 
                    || action === 'booking' 
                    || (Boolean(meta.courier_name && meta.awb_number) && !isLostAction);

                if (bookingSection) {
                    if (isBookingAction && (meta.courier_name || meta.awb_number || next.courier_name || next.awb_number)) {
                        bookingSection.style.display = 'flex';

                        const bCourier = meta.courier_name || next.courier_name || prev.courier_name || 'N/A';
                        const bAwb = meta.awb_number || next.awb_number || prev.awb_number || meta.tracking_number || next.tracking_number || 'N/A';
                        const bTrackUrl = meta.tracking_url || next.tracking_url || prev.tracking_url || null;
                        const bCost = meta.shipping_cost !== undefined && meta.shipping_cost !== null
                            ? meta.shipping_cost
                            : (next.shipping_cost !== undefined && next.shipping_cost !== null ? next.shipping_cost : prev.shipping_cost);

                        let bCostFormatted = '₹0.00';
                        if (bCost !== undefined && bCost !== null && bCost !== '') {
                            bCostFormatted = '₹' + Number(bCost).toFixed(2);
                        }

                        // Weight & Dimensions
                        const bWeight = meta.weight || next.weight || prev.weight || null;
                        const bLength = meta.length || next.length || prev.length || (meta.dimensions ? meta.dimensions.length : null) || null;
                        const bWidth = meta.width || next.width || prev.width || (meta.dimensions ? meta.dimensions.width : null) || null;
                        const bHeight = meta.height || next.height || prev.height || (meta.dimensions ? meta.dimensions.height : null) || null;

                        let pkgParts = [];
                        if (bWeight && Number(bWeight) > 0) {
                            const wg = Number(bWeight);
                            const kg = wg / 1000;
                            pkgParts.push(parseFloat(kg.toFixed(2)) + ' kg');
                        }
                        if (bLength && bWidth && bHeight) {
                            pkgParts.push(`${bLength}×${bWidth}×${bHeight} cm`);
                        }
                        const pkgText = pkgParts.length > 0 ? pkgParts.join(' • ') : 'Standard Parcel';

                        // Badge
                        const typeBadge = document.getElementById('detail-booking-type-badge');
                        if (typeBadge) {
                            typeBadge.textContent = (meta.booking_type || (action === 'manual_booking' ? 'Manual Booking' : 'Courier Booking')).toUpperCase();
                        }

                        const courierEl = document.getElementById('detail-booking-courier');
                        if (courierEl) courierEl.textContent = bCourier;

                        const awbEl = document.getElementById('detail-booking-awb');
                        if (awbEl) awbEl.textContent = bAwb;

                        const trackLink = document.getElementById('detail-booking-track-link');
                        if (trackLink) {
                            if (bTrackUrl && bTrackUrl !== '#' && bTrackUrl.trim() !== '') {
                                trackLink.href = bTrackUrl;
                                trackLink.style.display = 'inline-flex';
                            } else {
                                trackLink.style.display = 'none';
                            }
                        }

                        const costEl = document.getElementById('detail-booking-cost');
                        if (costEl) costEl.textContent = bCostFormatted;

                        const pkgEl = document.getElementById('detail-booking-package');
                        if (pkgEl) pkgEl.textContent = pkgText;

                        const statusPill = document.getElementById('detail-booking-status-pill');
                        if (statusPill) {
                            const bStatus = meta.shipment_status || next.shipment_status || 'booked';
                            statusPill.textContent = String(bStatus).replace(/_/g, ' ').toUpperCase();
                        }
                    } else {
                        bookingSection.style.display = 'none';
                    }
                }

                // Determine if diff comparison should be hidden
                const isCreate = action === 'create' || (action !== 'update' && action !== 'edit' && action !== 'status_change' && Object.keys(prev).length === 0 && Object.keys(next).length > 0);
                const isCreationOrShipmentAction = isCreate 
                    || isBookingAction
                    || isLostAction
                    || action === 'cancel_booking' 
                    || action === 'manifest' 
                    || action === 'cancel' 
                    || action === 'bulk_create_shipment' 
                    || action === 'update_status'
                    || action === 'import' 
                    || action === 'delete' 
                    || action === 'login' 
                    || action === 'logout' 
                    || action === 'login_failed' 
                    || mod === 'shipments' 
                    || mod === 'manifests';

                const changesSection = document.getElementById('detail-changes-section');
                const diffTable = document.getElementById('detail-diff-table');
                const changesCount = document.getElementById('detail-changes-count');

                if (changesSection && diffTable) {
                    if (isCreationOrShipmentAction) {
                        changesSection.style.display = 'none';
                        diffTable.innerHTML = '';
                    } else {
                        const allKeys = [...new Set([...Object.keys(prev), ...Object.keys(next)])]
                            .filter(k => !['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password'].includes(k))
                            .filter(k => isDifferent(prev[k], next[k]));

                        if (allKeys.length > 0) {
                            changesSection.style.display = 'flex';
                            if (changesCount) changesCount.textContent = `${allKeys.length} field(s) modified`;
                            diffTable.innerHTML = '';

                            // Header row inside the single container
                            const header = document.createElement('div');
                            header.style.display = 'grid';
                            header.style.gridTemplateColumns = 'minmax(120px, 160px) 1fr 20px 1fr';
                            header.style.gap = '10px';
                            header.style.padding = '6px 12px';
                            header.style.background = 'var(--color-surface-subtle, #f8fafc)';
                            header.style.borderBottom = '1px solid var(--color-border)';
                            header.style.fontSize = '0.67rem';
                            header.style.fontWeight = '700';
                            header.style.textTransform = 'uppercase';
                            header.style.letterSpacing = '0.03em';
                            header.style.color = 'var(--color-muted)';
                            header.style.alignItems = 'center';
                            header.style.minWidth = '420px';
                            header.innerHTML = `
                                <div>Field Name</div>
                                <div style="color: #be123c; display: flex; align-items: center; gap: 4px;">
                                    <span style="display: inline-block; width: 5px; height: 5px; border-radius: 50%; background: #e11d48;"></span>
                                    Previous (From)
                                </div>
                                <div style="visibility: hidden; text-align: center;">➔</div>
                                <div style="color: #15803d; display: flex; align-items: center; gap: 4px;">
                                    <span style="display: inline-block; width: 5px; height: 5px; border-radius: 50%; background: #16a34a;"></span>
                                    New (To)
                                </div>
                            `;
                            diffTable.appendChild(header);

                            allKeys.forEach((key, idx) => {
                                const prevVal = prev[key];
                                const nextVal = next[key];
                                const isLast = idx === allKeys.length - 1;

                                const row = document.createElement('div');
                                row.style.display = 'grid';
                                row.style.gridTemplateColumns = 'minmax(120px, 160px) 1fr 20px 1fr';
                                row.style.gap = '10px';
                                row.style.padding = '6px 12px';
                                row.style.alignItems = 'center';
                                row.style.background = 'var(--color-surface, #ffffff)';
                                row.style.minWidth = '420px';
                                if (!isLast) {
                                    row.style.borderBottom = '1px solid #f1f5f9';
                                }

                                row.innerHTML = `
                                    <div style="font-weight: 600; font-size: 0.74rem; color: #475569; word-break: break-word;">
                                        ${escapeHtml(formatFieldLabel(key))}
                                    </div>
                                    <div style="min-width: 0; word-break: break-word;">
                                        <div style="display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 4px; background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; font-size: 0.78rem; font-weight: 600; max-width: 100%;">
                                            ${formatFieldValue(prevVal, key)}
                                        </div>
                                    </div>
                                    <div style="display: flex; align-items: center; justify-content: center; color: #cbd5e1; font-size: 0.75rem; font-weight: 600;">➔</div>
                                    <div style="min-width: 0; word-break: break-word;">
                                        <div style="display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 4px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; font-size: 0.78rem; font-weight: 600; max-width: 100%;">
                                            ${formatFieldValue(nextVal, key)}
                                        </div>
                                    </div>
                                `;
                                diffTable.appendChild(row);
                            });
                        } else {
                            changesSection.style.display = 'none';
                        }
                    }
                }

                // Metadata / Remarks section
                const metaSection = document.getElementById('detail-metadata-section');
                const metaContent = document.getElementById('detail-metadata-content');
                if (metaSection && metaContent) {
                    const cleanMeta = { ...meta };
                    delete cleanMeta.summary;
                    delete cleanMeta.record_name;
                    delete cleanMeta.record_id;
                    delete cleanMeta.id;
                    delete cleanMeta.user_id;
                    const keysToRemove = isLostAction
                        ? ['reason', 'lost_reason', 'previous_courier', 'previous_awb', 'courier_name', 'awb_number', 'shipping_cost_retained', 'previous_shipping_cost', 'user_note', 'note', 'order_number', 'order_id', 'customer_name', 'customer_phone', 'new_shipment_status']
                        : (isBookingAction
                            ? ['courier_name', 'awb_number', 'tracking_url', 'shipping_cost', 'booking_type', 'booking_date', 'weight', 'dimensions', 'length', 'width', 'height', 'order_id', 'record_id', 'record_name', 'order_number', 'customer_name', 'customer_phone', 'summary', 'shipment_id', 'shipped_at', 'shipment_status']
                            : []);

                    keysToRemove.forEach(k => delete cleanMeta[k]);

                    if (Object.keys(cleanMeta).length > 0) {
                        metaSection.style.display = 'flex';
                        let metaHtml = '<div style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px;">';
                        for (const [k, v] of Object.entries(cleanMeta)) {
                            const formattedK = formatFieldLabel(k);
                            let formattedV = v;
                            if (typeof v === 'object' && v !== null) {
                                formattedV = JSON.stringify(v);
                            } else if (typeof v === 'string') {
                                const parsed = tryParseJson(v);
                                if (typeof parsed === 'object') formattedV = JSON.stringify(parsed);
                            }
                            metaHtml += `
                                <div style="background: var(--color-surface, #ffffff); border: 1px solid var(--color-border); border-radius: 4px; padding: 2.5px 8px; display: inline-flex; align-items: center; gap: 4px;">
                                    <span style="font-size: 0.66rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.02em;">${escapeHtml(formattedK)}:</span>
                                    <span style="font-size: 0.78rem; font-weight: 600; color: var(--color-text); word-break: break-word;">${escapeHtml(String(formattedV))}</span>
                                </div>
                            `;
                        }
                        metaHtml += '</div>';
                        metaContent.innerHTML = metaHtml;
                    } else {
                        metaSection.style.display = 'none';
                    }
                }

                // Show modal
                const modal = document.getElementById('log-details-modal');
                if (modal) {
                    modal.style.display = 'flex';
                }
            } catch (err) {
                console.error('Error rendering activity log modal:', err);
            }
        };

        window.closeLogModal = function() {
            const modal = document.getElementById('log-details-modal');
            if (modal) {
                modal.style.display = 'none';
            }
        };

        // Event Listeners
        document.addEventListener('DOMContentLoaded', function () {
            // Document-wide delegated click listener for View buttons
            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-view-log');
                if (btn) {
                    e.preventDefault();
                    const logId = btn.getAttribute('data-log-id');
                    if (logId) {
                        window.openLogModalById(logId);
                    }
                }
            });

            // Close modal on click outside
            const modal = document.getElementById('log-details-modal');
            if (modal) {
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        window.closeLogModal();
                    }
                });
            }

            // Close modal on ESC key
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('log-details-modal');
                    if (modal && modal.style.display !== 'none') {
                        window.closeLogModal();
                    }
                }
            });
        });
    </script>
@endsection
