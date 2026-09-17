@extends('layouts.app')

@section('page_title', 'Activity Logs')
@section('page_subtitle', 'Comprehensive audit trail for every system event, update, and batch import')

@section('content')
    <!-- Filter & Search Toolbar -->
    <div class="card" style="padding: 6px 12px; margin-bottom: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form method="GET" action="{{ route('activity-logs.index') }}" style="display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <!-- Search Keyword -->
            <label style="flex: 2; min-width: 180px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Search Logs</span>
                <div style="position: relative; display: flex; align-items: center;">
                    <svg style="position: absolute; left: 8px; width: 13px; height: 13px; color: var(--color-muted); pointer-events: none;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, Project, User, Summary, IP..." style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 8px 0 28px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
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

            <!-- Action Filter -->
            <label style="flex: 1; min-width: 120px; max-width: 150px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Action</span>
                <select name="action" style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 20px 0 8px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All Actions</option>
                    <option value="import" {{ request('action') === 'import' ? 'selected' : '' }}>CSV Import</option>
                    <option value="update" {{ request('action') === 'update' ? 'selected' : '' }}>Update</option>
                    <option value="create" {{ request('action') === 'create' ? 'selected' : '' }}>Create</option>
                    <option value="delete" {{ request('action') === 'delete' ? 'selected' : '' }}>Delete</option>
                    <option value="booking" {{ request('action') === 'booking' ? 'selected' : '' }}>Booking</option>
                    <option value="manifest" {{ request('action') === 'manifest' ? 'selected' : '' }}>Manifest</option>
                    <option value="cancel" {{ request('action') === 'cancel' ? 'selected' : '' }}>Cancel</option>
                    <option value="login" {{ request('action') === 'login' ? 'selected' : '' }}>Login</option>
                    <option value="logout" {{ request('action') === 'logout' ? 'selected' : '' }}>Logout</option>
                    <option value="login_failed" {{ request('action') === 'login_failed' ? 'selected' : '' }}>Login Failed</option>
                </select>
            </label>

            <!-- Status Filter -->
            <label style="flex: 1; min-width: 90px; max-width: 120px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Status</span>
                <select name="status" style="width: 100%; height: 30px; border-radius: 5px; border: 1px solid var(--color-border); padding: 0 20px 0 8px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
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
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 140px;">Date & Time</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 130px;">User</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 90px;">Module</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 90px;">Action</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Activity Description</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 75px; text-align: center;">Status</th>
                <th style="padding: 6px 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted); white-space: nowrap; width: 65px; text-align: center;">Details</th>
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
                        'settings'   => ['bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1'],
                        'auth'       => ['bg' => '#f8fafc', 'text' => '#334155', 'border' => '#e2e8f0'],
                    ];
                    $mColor = $moduleColors[strtolower($log->module)] ?? ['bg' => '#f1f5f9', 'text' => '#475569', 'border' => '#cbd5e1'];

                    $actionColors = [
                        'import'       => ['bg' => '#e0e7ff', 'text' => '#3730a3'],
                        'create'       => ['bg' => '#dcfce7', 'text' => '#15803d'],
                        'update'       => ['bg' => '#e0f2fe', 'text' => '#0369a1'],
                        'delete'       => ['bg' => '#fee2e2', 'text' => '#b91c1c'],
                        'booking'      => ['bg' => '#ccfbf1', 'text' => '#115e59'],
                        'cancel'       => ['bg' => '#fef2f2', 'text' => '#991b1b'],
                        'manifest'     => ['bg' => '#fef3c7', 'text' => '#92400e'],
                        'login'        => ['bg' => '#f0fdf4', 'text' => '#166534'],
                        'logout'       => ['bg' => '#f3f4f6', 'text' => '#4b5563'],
                        'login_failed' => ['bg' => '#ffe4e6', 'text' => '#9f1239'],
                    ];
                    $aColor = $actionColors[strtolower($log->action)] ?? ['bg' => '#f3f4f6', 'text' => '#374151'];

                    $userName = optional($log->user)->name ?? 'System';
                    $userInitials = strtoupper(substr($userName, 0, 2));
                @endphp
                <tr style="border-bottom: 1px solid var(--color-border); transition: background 0.15s ease;" onmouseover="this.style.background='var(--color-surface-hover, #f8fafc)'" onmouseout="this.style.background='transparent'">
                    <!-- Timestamp -->
                    <td style="padding: 4px 8px; white-space: nowrap; vertical-align: middle;">
                        <div style="font-weight: 600; color: var(--color-text);">
                            {{ $log->created_at ? $log->created_at->format('d M Y') : '—' }}
                        </div>
                        <div style="font-size: 0.74rem; color: var(--color-muted);">
                            {{ $log->created_at ? $log->created_at->format('h:i:s A') : '' }}
                            @if($log->created_at)
                                <span style="font-size: 0.71rem; opacity: 0.8;">({{ $log->created_at->diffForHumans(null, true) }})</span>
                            @endif
                        </div>
                    </td>

                    <!-- User -->
                    <td style="padding: 4px 8px; vertical-align: middle;">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <div style="min-width: 0;">
                                <div style="font-weight: 600; color: var(--color-text); font-size: 0.84rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                    {{ $userName }}
                                </div>
                            </div>
                            @if($log->ip_address)
                                <div style="font-size: 0.71rem; color: var(--color-muted); font-family: monospace;">
                                    {{ $log->ip_address }}
                                </div>
                            @endif
                        </div>
                    </td>

                    <!-- Module -->
                    <td style="padding: 4px 8px; vertical-align: middle;">
                        <span style="display: inline-block; padding: 1.5px 6px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; background: {{ $mColor['bg'] }}; color: {{ $mColor['text'] }}; border: 1px solid {{ $mColor['border'] }};">
                            {{ $log->module }}
                        </span>
                    </td>

                    <!-- Action -->
                    <td style="padding: 4px 8px; vertical-align: middle;">
                        <span style="display: inline-block; padding: 1.5px 6px; border-radius: 4px; font-size: 0.72rem; font-weight: 600; text-transform: capitalize; background: {{ $aColor['bg'] }}; color: {{ $aColor['text'] }};">
                            {{ str_replace('_', ' ', $log->action) }}
                        </span>
                    </td>

                    <!-- Activity Summary -->
                    <td style="padding: 4px 8px; vertical-align: middle;">
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span style="font-weight: 500; color: var(--color-text); line-height: 1.3;">
                                {{ $log->summary }}
                            </span>
                            @if($log->action === 'import' && isset($log->metadata['imported_count']))
                                <span style="display: inline-flex; align-items: center; gap: 3px; padding: 1px 5px; border-radius: 10px; background: #e0e7ff; color: #3730a3; font-size: 0.71rem; font-weight: 700;">
                                    {{ $log->metadata['imported_count'] }} Orders
                                </span>
                            @elseif($log->action === 'delete' && isset($log->metadata['deleted_count']) && (int)$log->metadata['deleted_count'] > 1)
                                <span style="display: inline-flex; align-items: center; gap: 3px; padding: 1px 5px; border-radius: 10px; background: #fee2e2; color: #991b1b; font-size: 0.71rem; font-weight: 700;">
                                    {{ $log->metadata['deleted_count'] }} Orders
                                </span>
                            @endif
                        </div>
                    </td>

                    <!-- Status -->
                    <td style="padding: 4px 8px; text-align: center; vertical-align: middle;">
                        @if($log->status === 'success')
                            <span class="badge badge-success" style="padding: 1.5px 6px; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-radius: 4px;">Success</span>
                        @else
                            <span class="badge badge-warning" style="padding: 1.5px 6px; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; border-radius: 4px; background: #fee2e2; color: #991b1b;">{{ $log->status }}</span>
                        @endif
                    </td>

                    <!-- Details Button -->
                    <td style="padding: 4px 8px; text-align: center; vertical-align: middle;">
                        <button class="btn btn-view-log" 
                                data-log="{{ json_encode($log) }}" 
                                data-username="{{ $userName }}" 
                                data-date="{{ $log->created_at ? $log->created_at->format('d M Y, h:i:s A') : '' }}"
                                style="padding: 2px 8px; font-size: 0.75rem; border-radius: 4px; height: 23px; min-height: 23px; margin: 0; border: 1px solid var(--color-border); font-weight: 600; background: var(--color-surface); color: var(--color-text); cursor: pointer; display: inline-flex; align-items: center; gap: 3px;">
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
    <div id="log-details-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/50 backdrop-blur-xs transition-opacity duration-200" style="display: none;">
        <div class="bg-white rounded-2xl max-w-3xl w-full border border-gray-200 shadow-2xl overflow-hidden flex flex-col max-h-[88vh] animate-in fade-in zoom-in-95 duration-200" style="background: var(--color-surface, #ffffff); border: 1px solid var(--color-border); border-radius: 16px; max-width: 760px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between" style="padding: 16px 20px; border-bottom: 1px solid var(--color-border); background: var(--color-surface-subtle, #f8fafc); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 38px; height: 38px; border-radius: 10px; background: var(--color-primary, #2563eb); color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; font-weight: 700;">
                        📋
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900" id="modal-title" style="margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--color-text);">Activity Audit Details</h3>
                        <p class="text-xs text-gray-500" id="modal-subtitle" style="margin: 2px 0 0 0; font-size: 0.78rem; color: var(--color-muted);">Detailed audit trial and state change breakdown</p>
                    </div>
                </div>
                <button onclick="closeLogModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer border-0 bg-transparent flex items-center justify-center" style="cursor: pointer; background: transparent; border: none; padding: 6px; border-radius: 6px; color: var(--color-muted);">
                    <svg style="width: 20px; height: 20px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="px-6 py-5 overflow-y-auto" style="padding: 20px; overflow-y: auto; max-height: calc(88vh - 130px); display: flex; flex-direction: column; gap: 16px;">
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
                        <span id="detail-module" style="display: block; font-size: 0.85rem; font-weight: 700; color: var(--color-primary); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Action</span>
                        <span id="detail-action" style="display: block; font-size: 0.85rem; font-weight: 600; text-transform: capitalize; color: var(--color-text); margin-top: 2px;">-</span>
                    </div>
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;">Status</span>
                        <span id="detail-status" style="display: inline-block; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; margin-top: 2px;">-</span>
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

                <!-- Target Entity Card -->
                <div id="detail-target-section" style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 10px;">
                    <div>
                        <span style="display: block; font-size: 0.7rem; font-weight: 700; color: var(--color-muted); text-transform: uppercase; letter-spacing: 0.03em;" id="detail-identifier-label">Target Record</span>
                        <span id="detail-identifier" style="font-size: 0.92rem; font-weight: 700; color: var(--color-text);">-</span>
                    </div>
                </div>

                <!-- Field-by-Field Diff Section (Updations & Changes) -->
                <div id="detail-changes-section" style="display: none; flex-direction: column; gap: 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--color-muted);">
                            Field Changes (Before ➔ After)
                        </span>
                        <span id="detail-changes-count" style="font-size: 0.72rem; color: var(--color-muted); font-weight: 600;"></span>
                    </div>

                    <div id="detail-diff-table" style="display: flex; flex-direction: column; gap: 8px;">
                        <!-- Dynamically populated field comparison cards -->
                    </div>
                </div>

                <!-- Raw Metadata / Remarks Section -->
                <div id="detail-metadata-section" style="display: none; flex-direction: column; gap: 6px; padding: 12px 14px; background: var(--color-surface-subtle, #f8fafc); border: 1px solid var(--color-border); border-radius: 10px;">
                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">Additional Metadata / Remarks</span>
                    <div id="detail-metadata-content" style="font-size: 0.82rem; color: var(--color-text); line-height: 1.4; word-break: break-all;"></div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end" style="padding: 14px 20px; border-top: 1px solid var(--color-border); background: var(--color-surface-subtle, #f8fafc); display: flex; justify-content: flex-end;">
                <button onclick="closeLogModal()" class="btn btn-primary" style="padding: 7px 20px; font-size: 0.88rem; font-weight: 600; cursor: pointer; border-radius: 8px;">Close</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-view-log').forEach(btn => {
                btn.addEventListener('click', function () {
                    const log = JSON.parse(this.getAttribute('data-log'));
                    const username = this.getAttribute('data-username');
                    const date = this.getAttribute('data-date');
                    openLogModal(log, username, date);
                });
            });

            // Close modal when clicking outside content
            const modal = document.getElementById('log-details-modal');
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeLogModal();
                }
            });

            // Close on ESC
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.style.display !== 'none') {
                    closeLogModal();
                }
            });
        });

        function openLogModal(log, userName, formattedDate) {
            document.getElementById('detail-date').textContent = formattedDate || '—';
            document.getElementById('detail-user').textContent = userName || 'System';
            document.getElementById('detail-ip').textContent = log.ip_address || '—';
            document.getElementById('detail-module').textContent = (log.module || '-').toUpperCase();
            document.getElementById('detail-action').textContent = (log.action || '-').replace(/_/g, ' ');
            document.getElementById('detail-summary-text').textContent = log.summary || 'No summary available.';

            // Status Badge
            const statusBadge = document.getElementById('detail-status');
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

            // Target Entity Resolution
            const targetSection = document.getElementById('detail-target-section');
            const identifierLabel = document.getElementById('detail-identifier-label');
            const identifierValue = document.getElementById('detail-identifier');

            let label = 'Target Record';
            const mod = (log.module || '').toLowerCase();
            if (mod === 'orders') label = 'Order';
            else if (mod === 'projects') label = 'Project';
            else if (mod === 'users') label = 'User';
            else if (mod === 'manifests') label = 'Manifest';
            else if (mod === 'warehouses') label = 'Warehouse';
            else if (mod === 'settings') label = 'Setting Key';

            identifierLabel.textContent = label;
            identifierValue.textContent = log.record_identifier || '—';

            // CSV Batch Import Section
            const importSection = document.getElementById('detail-import-section');
            if (log.action === 'import' && log.metadata && log.metadata.imported_count) {
                importSection.style.display = 'flex';
                document.getElementById('detail-import-count-badge').textContent = log.metadata.imported_count + ' Orders Imported';
                document.getElementById('detail-import-file').textContent = log.metadata.file_name || 'CSV File';
                document.getElementById('detail-import-project').textContent = log.metadata.project_name || 'Project #' + (log.metadata.project_id || '-');

                const sampleWrap = document.getElementById('detail-import-samples-wrap');
                const sampleContainer = document.getElementById('detail-import-samples');
                sampleContainer.innerHTML = '';
                if (log.metadata.order_numbers && Array.isArray(log.metadata.order_numbers) && log.metadata.order_numbers.length > 0) {
                    sampleWrap.style.display = 'flex';
                    log.metadata.order_numbers.forEach(num => {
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
                    if (log.metadata.imported_count > log.metadata.order_numbers.length) {
                        const morePill = document.createElement('span');
                        morePill.style.fontSize = '0.75rem';
                        morePill.style.color = '#6366f1';
                        morePill.style.fontWeight = '600';
                        morePill.style.alignSelf = 'center';
                        morePill.textContent = `+ ${log.metadata.imported_count - log.metadata.order_numbers.length} more`;
                        sampleContainer.appendChild(morePill);
                    }
                } else {
                    sampleWrap.style.display = 'none';
                }
            } else {
                importSection.style.display = 'none';
            }

            // Bulk Delete Section
            const deleteSection = document.getElementById('detail-delete-section');
            if (log.action === 'delete' && log.metadata && log.metadata.deleted_count && Number(log.metadata.deleted_count) > 1) {
                deleteSection.style.display = 'flex';
                document.getElementById('detail-delete-count-badge').textContent = log.metadata.deleted_count + ' Orders Deleted';

                const deleteSamplesWrap = document.getElementById('detail-delete-samples-wrap');
                const deleteSamplesContainer = document.getElementById('detail-delete-samples');
                deleteSamplesContainer.innerHTML = '';
                if (log.metadata.order_numbers && Array.isArray(log.metadata.order_numbers) && log.metadata.order_numbers.length > 0) {
                    deleteSamplesWrap.style.display = 'flex';
                    log.metadata.order_numbers.forEach(num => {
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
                    if (log.metadata.deleted_count > log.metadata.order_numbers.length) {
                        const morePill = document.createElement('span');
                        morePill.style.fontSize = '0.75rem';
                        morePill.style.color = '#e11d48';
                        morePill.style.fontWeight = '600';
                        morePill.style.alignSelf = 'center';
                        morePill.textContent = `+ ${log.metadata.deleted_count - log.metadata.order_numbers.length} more`;
                        deleteSamplesContainer.appendChild(morePill);
                    }
                } else {
                    deleteSamplesWrap.style.display = 'none';
                }
            } else {
                deleteSection.style.display = 'none';
            }

            // Updations & Changes Section
            const prev = log.previous_value || {};
            const next = log.new_value || {};
            const changesSection = document.getElementById('detail-changes-section');
            const diffTable = document.getElementById('detail-diff-table');
            const changesCount = document.getElementById('detail-changes-count');

            diffTable.innerHTML = '';

            function normalizeValue(obj) {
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

            function formatFieldLabel(key) {
                return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            }

            function formatFieldValue(val, key) {
                if (val === null || val === undefined || val === '') {
                    return '<span style="color: #94a3b8; font-style: italic;">(empty)</span>';
                }
                if (typeof val === 'boolean') {
                    return val ? '<span style="font-weight: 700; color: #16a34a;">Yes</span>' : '<span style="font-weight: 700; color: #dc2626;">No</span>';
                }
                if (Array.isArray(val)) {
                    if (val.length === 0) return '<span style="color: #94a3b8; font-style: italic;">(empty list)</span>';
                    if (key === 'project_requirements' || key === 'plant_items') {
                        return '<div style="display: flex; flex-direction: column; gap: 3px;">' + val.map(item => {
                            if (typeof item === 'object' && item !== null) {
                                const name = item.name || '';
                                const qty = item.quantity !== undefined ? ` <strong style="color: #475569;">(${item.quantity} Qty)</strong>` : '';
                                const cat = item.category ? ` <span style="font-size: 0.7rem; background: #e2e8f0; padding: 1px 4px; border-radius: 4px; color: #475569;">${item.category}</span>` : '';
                                return `<div style="font-size: 0.78rem;">• ${escapeHtml(name)}${qty}${cat}</div>`;
                            }
                            return `<div style="font-size: 0.78rem;">• ${escapeHtml(String(item))}</div>`;
                        }).join('') + '</div>';
                    }
                    return '<div style="display: flex; flex-direction: column; gap: 2px;">' + val.map(v => `<div style="font-size: 0.78rem;">• ${escapeHtml(typeof v === 'object' ? JSON.stringify(v) : String(v))}</div>`).join('') + '</div>';
                }
                if (typeof val === 'object') {
                    return '<div style="font-size: 0.78rem; font-family: monospace;">' + Object.entries(val).map(([k, v]) => `<div><strong>${escapeHtml(k)}:</strong> ${escapeHtml(String(v))}</div>`).join('') + '</div>';
                }

                // Check for status badges
                const str = String(val);
                if (key.includes('status')) {
                    const statusColors = {
                        'booked': '#0ea5e9', 'confirmed': '#10b981', 'pending': '#f59e0b',
                        'cancelled': '#ef4444', 'manifested': '#8b5cf6', 'delivered': '#10b981',
                        'in_transit': '#06b6d4'
                    };
                    const color = statusColors[str.toLowerCase()] || '#64748b';
                    return `<span style="display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; background: ${color}20; color: ${color}; border: 1px solid ${color}40;">${escapeHtml(str.replace(/_/g, ' '))}</span>`;
                }

                return `<span style="word-break: break-word;">${escapeHtml(str)}</span>`;
            }

            const allKeys = [...new Set([...Object.keys(prev), ...Object.keys(next)])]
                .filter(k => !['updated_at', 'created_at', 'deleted_at', 'remember_token', 'password'].includes(k))
                .filter(k => isDifferent(prev[k], next[k]));

            if (allKeys.length > 0) {
                changesSection.style.display = 'flex';
                changesCount.textContent = `${allKeys.length} field(s) modified`;

                allKeys.forEach(key => {
                    const prevVal = prev[key];
                    const nextVal = next[key];

                    const row = document.createElement('div');
                    row.style.display = 'flex';
                    row.style.flexDirection = 'column';
                    row.style.gap = '6px';
                    row.style.padding = '10px 14px';
                    row.style.background = 'var(--color-surface, #ffffff)';
                    row.style.border = '1px solid var(--color-border)';
                    row.style.borderRadius = '8px';

                    row.innerHTML = `
                        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: #64748b;">
                            ${formatFieldLabel(key)}
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 10px; align-items: center;">
                            <!-- Previous Value -->
                            <div style="padding: 8px 12px; border-radius: 6px; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: 0.84rem;">
                                <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: #be123c; margin-bottom: 2px;">FROM</div>
                                ${formatFieldValue(prevVal, key)}
                            </div>

                            <!-- Arrow Indicator -->
                            <div style="color: #94a3b8; font-size: 1.1rem; font-weight: 700;">➔</div>

                            <!-- New Value -->
                            <div style="padding: 8px 12px; border-radius: 6px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.84rem; font-weight: 500;">
                                <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: #15803d; margin-bottom: 2px;">TO</div>
                                ${formatFieldValue(nextVal, key)}
                            </div>
                        </div>
                    `;
                    diffTable.appendChild(row);
                });
            } else {
                changesSection.style.display = 'none';
            }

            // Metadata / Remarks section
            const metaSection = document.getElementById('detail-metadata-section');
            const metaContent = document.getElementById('detail-metadata-content');
            const meta = log.metadata || {};
            const cleanMeta = { ...meta };
            delete cleanMeta.summary;
            delete cleanMeta.record_name;
            delete cleanMeta.record_id;
            delete cleanMeta.id;
            delete cleanMeta.user_id;

            if (Object.keys(cleanMeta).length > 0) {
                metaSection.style.display = 'flex';
                let metaHtml = '<ul style="margin: 0; padding-left: 18px; display: flex; flex-direction: column; gap: 4px;">';
                for (const [k, v] of Object.entries(cleanMeta)) {
                    const formattedK = formatFieldLabel(k);
                    const formattedV = typeof v === 'object' ? JSON.stringify(v) : String(v);
                    metaHtml += `<li><strong>${escapeHtml(formattedK)}:</strong> ${escapeHtml(formattedV)}</li>`;
                }
                metaHtml += '</ul>';
                metaContent.innerHTML = metaHtml;
            } else {
                metaSection.style.display = 'none';
            }

            const modal = document.getElementById('log-details-modal');
            modal.style.display = 'flex';
        }

        function closeLogModal() {
            const modal = document.getElementById('log-details-modal');
            modal.style.display = 'none';
        }

        function escapeHtml(str) {
            if (typeof str !== 'string') return str;
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    </script>
@endsection
