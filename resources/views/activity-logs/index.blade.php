@extends('layouts.app')

@section('page_title', 'Activity Logs')
@section('page_subtitle', 'Audit trail for every logged system action')

@section('content')
    <div class="card" style="padding: 10px 16px; margin-bottom: 16px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 10px;">
        <form method="GET" action="{{ route('activity-logs.index') }}" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <label style="flex: 1; min-width: 140px; max-width: 180px; display: flex; flex-direction: column; gap: 3px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Module</span>
                <select name="module" style="width: 100%; height: 34px; border-radius: 6px; border: 1px solid var(--color-border); padding: 0 10px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.84rem;">
                    <option value="">All Modules</option>
                    <option value="auth" {{ request('module') === 'auth' ? 'selected' : '' }}>Auth</option>
                    <option value="users" {{ request('module') === 'users' ? 'selected' : '' }}>Users</option>
                    <option value="projects" {{ request('module') === 'projects' ? 'selected' : '' }}>Projects</option>
                    <option value="orders" {{ request('module') === 'orders' ? 'selected' : '' }}>Orders</option>
                    <option value="warehouses" {{ request('module') === 'warehouses' ? 'selected' : '' }}>Warehouses</option>
                    <option value="manifests" {{ request('module') === 'manifests' ? 'selected' : '' }}>Manifests</option>
                    <option value="shipments" {{ request('module') === 'shipments' ? 'selected' : '' }}>Shipments</option>
                    <option value="settings" {{ request('module') === 'settings' ? 'selected' : '' }}>Settings</option>
                    <option value="documents" {{ request('module') === 'documents' ? 'selected' : '' }}>Documents</option>
                </select>
            </label>
            <label style="flex: 1; min-width: 140px; max-width: 180px; display: flex; flex-direction: column; gap: 3px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Action</span>
                <select name="action" style="width: 100%; height: 34px; border-radius: 6px; border: 1px solid var(--color-border); padding: 0 10px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.84rem;">
                    <option value="">All Actions</option>
                    <option value="login" {{ request('action') === 'login' ? 'selected' : '' }}>Login</option>
                    <option value="login_failed" {{ request('action') === 'login_failed' ? 'selected' : '' }}>Login Failed</option>
                    <option value="logout" {{ request('action') === 'logout' ? 'selected' : '' }}>Logout</option>
                    <option value="create" {{ request('action') === 'create' ? 'selected' : '' }}>Create</option>
                    <option value="update" {{ request('action') === 'update' ? 'selected' : '' }}>Update</option>
                    <option value="delete" {{ request('action') === 'delete' ? 'selected' : '' }}>Delete</option>
                    <option value="booking" {{ request('action') === 'booking' ? 'selected' : '' }}>Booking</option>
                    <option value="cancel" {{ request('action') === 'cancel' ? 'selected' : '' }}>Cancel</option>
                    <option value="manifest" {{ request('action') === 'manifest' ? 'selected' : '' }}>Manifest</option>
                </select>
            </label>
            <label style="flex: 1; min-width: 140px; max-width: 180px; display: flex; flex-direction: column; gap: 3px; font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Status</span>
                <select name="status" style="width: 100%; height: 34px; border-radius: 6px; border: 1px solid var(--color-border); padding: 0 10px; background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.84rem;">
                    <option value="">All Statuses</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Failed</option>
                </select>
            </label>
            <div style="display: flex; gap: 6px; align-items: center;">
                <button class="btn btn-primary" type="submit" style="height: 34px; padding: 0 14px; font-size: 0.84rem; font-weight: 600; border-radius: 6px;">Filter</button>
                <a class="btn" href="{{ route('activity-logs.index') }}" style="height: 34px; padding: 0 12px; font-size: 0.84rem; border-radius: 6px; border: 1px solid var(--color-border); color: var(--color-text); background: var(--color-surface);">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Audit Records</h2>
            <p>{{ $logs->total() }} records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Date & Time</th>
                <th>User</th>
                <th>Module</th>
                <th>Action</th>
                <th>Status</th>
                <th>Details</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '—' }}</td>
                    <td>{{ optional($log->user)->name ?? 'System' }}</td>
                    <td style="text-transform: capitalize;">{{ $log->module }}</td>
                    <td style="text-transform: capitalize;">{{ str_replace('_', ' ', $log->action) }}</td>
                    <td><span class="badge {{ $log->status === 'success' ? 'badge-success' : 'badge-warning' }}" style="text-transform: capitalize;">{{ $log->status }}</span></td>
                    <td>
                        <button class="btn btn-view-log" 
                                data-log="{{ json_encode($log) }}" 
                                data-username="{{ optional($log->user)->name ?? 'System' }}" 
                                data-date="{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '' }}"
                                style="padding: 4px 10px; font-size: 0.82rem; border-radius: 6px; height: auto; min-height: 0; margin: 0; border: 1.5px solid var(--color-border); font-weight: 500;">
                            View
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6"><div class="empty">No activity logs yet.</div></td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $logs->links() }}
    </div>

    <!-- Activity Log Details Modal -->
    <div id="log-details-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-black/40 backdrop-blur-xs transition-opacity duration-200">
        <div class="bg-white rounded-2xl max-w-2xl w-full border border-gray-200 shadow-2xl overflow-hidden flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95 duration-200">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                <div>
                    <h3 class="font-semibold text-base text-gray-900" id="modal-title" style="margin: 0; font-size: 1.1rem;">Activity Log Details</h3>
                    <p class="text-xs text-gray-500 mt-0.5" id="modal-subtitle" style="margin: 0;">Detailed view of the logged event audit trial</p>
                </div>
                <button onclick="closeLogModal()" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition cursor-pointer border-0 bg-transparent flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Body -->
            <div class="px-6 py-5 overflow-y-auto space-y-5" style="max-height: 60vh;">
                <!-- Basic info grid -->
                <div class="grid grid-cols-2 gap-4 bg-gray-50/60 p-4 rounded-xl border border-gray-100" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem;">
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">Date & Time</span>
                        <span class="text-sm font-medium text-gray-800" id="detail-date" style="font-size: 0.9rem; color: #2d3748; font-weight: 500;">-</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">User</span>
                        <span class="text-sm font-medium text-gray-800" id="detail-user" style="font-size: 0.9rem; color: #2d3748; font-weight: 500;">-</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">Module</span>
                        <span class="text-sm font-medium text-gray-800" id="detail-module" style="font-size: 0.9rem; color: #2d3748; font-weight: 500; text-transform: capitalize;">-</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" id="detail-identifier-label" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">Identifier</span>
                        <span class="text-sm font-semibold text-gray-800" id="detail-identifier" style="font-size: 0.9rem; color: #2d3748; font-weight: 600;">-</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">Action</span>
                        <span class="text-sm font-medium text-gray-800" id="detail-action" style="font-size: 0.9rem; color: #2d3748; font-weight: 500; text-transform: capitalize;">-</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gray-400" style="font-size: 0.7rem; font-weight: 700; color: #8892a0; text-transform: uppercase;">Status</span>
                        <span id="detail-status" style="margin-top: 2px; text-transform: capitalize;">-</span>
                    </div>
                </div>

                <!-- Changes Diff block -->
                <div id="detail-changes-section" class="hidden space-y-3" style="display: flex; flex-direction: column; gap: 8px;">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400" style="font-size: 0.75rem; font-weight: 700; color: #8892a0; text-transform: uppercase; margin: 0;">Changes / Audit Trail</h4>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem;">
                        <!-- Previous Values -->
                        <div class="bg-red-50/50 border border-red-100 p-4 rounded-xl flex flex-col gap-2" style="background-color: #fffafb; border: 1px solid #fed7d7; padding: 16px; border-radius: 12px;">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide text-red-700 bg-red-100 px-2 py-0.5 rounded" style="font-size: 0.65rem; font-weight: 700; color: #c53030; background: #fed7d7; padding: 2px 6px; border-radius: 4px; width: fit-content; text-transform: uppercase;">
                                Previous Value
                            </span>
                            <div class="text-xs text-gray-700 font-mono space-y-1.5 overflow-y-auto" id="detail-prev-values" style="font-family: monospace; font-size: 0.78rem; max-height: 250px; display: flex; flex-direction: column; gap: 6px;">
                            </div>
                        </div>

                        <!-- New Values -->
                        <div class="bg-green-50/50 border border-green-100 p-4 rounded-xl flex flex-col gap-2" style="background-color: #f7fafc; border: 1px solid #c6f6d5; padding: 16px; border-radius: 12px;">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide text-green-700 bg-green-100 px-2 py-0.5 rounded" style="font-size: 0.65rem; font-weight: 700; color: #22543d; background: #c6f6d5; padding: 2px 6px; border-radius: 4px; width: fit-content; text-transform: uppercase;">
                                New Value
                            </span>
                            <div class="text-xs text-gray-700 font-mono space-y-1.5 overflow-y-auto" id="detail-new-values" style="font-family: monospace; font-size: 0.78rem; max-height: 250px; display: flex; flex-direction: column; gap: 6px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 border-t border-gray-100 flex justify-end bg-gray-50">
                <button onclick="closeLogModal()" class="btn btn-primary" style="height: auto; padding: 8px 20px; font-size: 0.9rem; cursor: pointer; border-radius: 8px;">Close</button>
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
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeLogModal();
                }
            });
        });

        function openLogModal(log, userName, formattedDate) {
            document.getElementById('detail-date').textContent = formattedDate;
            document.getElementById('detail-user').textContent = userName;
            document.getElementById('detail-module').textContent = log.module || '-';
            document.getElementById('detail-action').textContent = (log.action || '-').replace(/_/g, ' ');

            // Resolve dynamic identifier label & value based on module
            let identifierLabel = 'Record ID';
            let identifierValue = '-';

            const module = log.module || '';
            if (module === 'orders') {
                identifierLabel = 'Order ID';
            } else if (module === 'projects') {
                identifierLabel = 'Project Name';
            } else if (module === 'users') {
                identifierLabel = 'User Name';
            } else if (module === 'manifests') {
                identifierLabel = 'Manifest ID';
            } else if (module === 'warehouses') {
                identifierLabel = 'Warehouse';
            } else if (module === 'settings') {
                identifierLabel = 'Setting';
            }

            // Attempt to resolve record_name from metadata or values fallback
            if (log.metadata && log.metadata.record_name !== undefined) {
                identifierValue = log.metadata.record_name;
            } else if (module === 'orders') {
                identifierValue = (log.new_value && log.new_value.order_number) || (log.previous_value && log.previous_value.order_number) || '-';
            } else if (module === 'projects' || module === 'users' || module === 'warehouses') {
                identifierValue = (log.new_value && log.new_value.name) || (log.previous_value && log.previous_value.name) || '-';
            } else if (module === 'settings') {
                identifierValue = (log.new_value && log.new_value.key) || (log.previous_value && log.previous_value.key) || '-';
            }

            // Fallback to record_id/id
            if (identifierValue === '-') {
                let rId = (log.metadata && log.metadata.record_id) || (log.new_value && log.new_value.id) || (log.previous_value && log.previous_value.id);
                if (rId !== undefined && rId !== null) {
                    if (module === 'manifests') {
                        identifierValue = 'Manifest #' + rId;
                    } else {
                        identifierValue = String(rId);
                    }
                }
            }

            document.getElementById('detail-identifier-label').textContent = identifierLabel;
            document.getElementById('detail-identifier').textContent = identifierValue;

            const statusBadge = document.getElementById('detail-status');
            statusBadge.className = 'badge';
            if (log.status === 'success') {
                statusBadge.textContent = 'success';
                statusBadge.classList.add('badge-success');
            } else {
                statusBadge.textContent = log.status || 'failed';
                statusBadge.classList.add('badge-warning');
            }

            // Changes Diff
            const prev = log.previous_value || {};
            const next = log.new_value || {};
            const prevContainer = document.getElementById('detail-prev-values');
            const nextContainer = document.getElementById('detail-new-values');
            const changesSection = document.getElementById('detail-changes-section');

            prevContainer.innerHTML = '';
            nextContainer.innerHTML = '';

            function normalizeValue(obj) {
                if (obj === null || obj === undefined) return null;
                if (Array.isArray(obj)) {
                    return obj.map(normalizeValue);
                }
                if (typeof obj === 'object') {
                    const sorted = {};
                    Object.keys(obj).sort().forEach(key => {
                        sorted[key] = normalizeValue(obj[key]);
                    });
                    return sorted;
                }
                return obj;
            }

            function isDifferent(v1, v2) {
                if (v1 === undefined && v2 === undefined) return false;
                if (v1 === undefined || v2 === undefined) return true;
                const norm1 = normalizeValue(v1);
                const norm2 = normalizeValue(v2);
                return JSON.stringify(norm1) !== JSON.stringify(norm2);
            }

            function formatValue(val, key) {
                if (val === null || val === undefined) {
                    return '';
                }
                if (typeof val === 'boolean') {
                    return val ? 'Yes' : 'No';
                }
                if (Array.isArray(val)) {
                    if (val.length === 0) return 'None';
                    if (key === 'project_requirements') {
                        return val.map(item => {
                            const name = item.name || '';
                            const qty = item.quantity !== undefined ? ` (${item.quantity} Qty)` : '';
                            const categoryLabels = {
                                'plants_name': 'Plant',
                                'master_box_type': 'Master Box',
                                'sub_box_type': 'Sub Box',
                                'pot_size': 'Pot Size',
                                'pot_type': 'Pot Type',
                                'brandings': 'Branding',
                                'box_pack_size': 'Pack Size',
                                'other': 'Other'
                            };
                            const cat = item.category ? ` [${categoryLabels[item.category] || item.category}]` : '';
                            return `• ${name}${qty}${cat}`;
                        }).join('\n');
                    }
                    if (key === 'plant_items') {
                        return val.map(item => `• ${item.name} (${item.quantity} Qty)`).join('\n');
                    }
                    if (typeof val[0] === 'object' && val[0] !== null) {
                        return val.map(item => {
                            return '• ' + Object.entries(item).map(([ik, iv]) => `${ik}: ${iv}`).join(', ');
                        }).join('\n');
                    }
                    return val.map(item => `• ${item}`).join('\n');
                }
                if (typeof val === 'object' && val !== null) {
                    return Object.entries(val).map(([k, v]) => `${k}: ${v}`).join('\n');
                }
                return String(val);
            }

            // Show only changed values
            const allKeys = [...new Set([...Object.keys(prev), ...Object.keys(next)])]
                .filter(k => k !== 'updated_at' && k !== 'created_at')
                .filter(k => isDifferent(prev[k], next[k]));

            if (allKeys.length > 0) {
                changesSection.classList.remove('hidden');
                changesSection.style.display = 'flex';
                allKeys.forEach(k => {
                    const prevVal = prev[k];
                    const nextVal = next[k];
                    
                    const prevStr = formatValue(prevVal, k);
                    const nextStr = formatValue(nextVal, k);

                    if (prevVal !== undefined) {
                        const item = document.createElement('div');
                        item.style.padding = '4px 6px';
                        item.style.borderRadius = '4px';
                        item.style.background = '#fff5f5';
                        item.style.color = '#9b2c2c';
                        item.innerHTML = `<strong style="font-size: 0.68rem; color: #718096; text-transform: uppercase; display: block; margin-bottom: 2px;">${escapeHtml(k)}:</strong> <span style="word-break: break-all; white-space: pre-line;">${escapeHtml(prevStr)}</span>`;
                        prevContainer.appendChild(item);
                    } else {
                        const item = document.createElement('div');
                        item.style.padding = '4px 6px';
                        item.style.color = '#a0aec0';
                        item.style.fontStyle = 'italic';
                        item.innerHTML = `<strong style="font-size: 0.68rem; color: #718096; text-transform: uppercase; display: block; margin-bottom: 2px;">${escapeHtml(k)}:</strong> <span>&lt;not set&gt;</span>`;
                        prevContainer.appendChild(item);
                    }

                    if (nextVal !== undefined) {
                        const item = document.createElement('div');
                        item.style.padding = '4px 6px';
                        item.style.borderRadius = '4px';
                        item.style.background = '#f0fff4';
                        item.style.color = '#22543d';
                        item.style.fontWeight = '600';
                        item.innerHTML = `<strong style="font-size: 0.68rem; color: #718096; text-transform: uppercase; display: block; margin-bottom: 2px;">${escapeHtml(k)}:</strong> <span style="word-break: break-all; white-space: pre-line;">${escapeHtml(nextStr)}</span>`;
                        nextContainer.appendChild(item);
                    } else {
                        const item = document.createElement('div');
                        item.style.padding = '4px 6px';
                        item.style.color = '#a0aec0';
                        item.style.fontStyle = 'italic';
                        item.innerHTML = `<strong style="font-size: 0.68rem; color: #718096; text-transform: uppercase; display: block; margin-bottom: 2px;">${escapeHtml(k)}:</strong> <span>&lt;deleted&gt;</span>`;
                        nextContainer.appendChild(item);
                    }
                });
            } else {
                changesSection.classList.add('hidden');
                changesSection.style.display = 'none';
            }

            const modal = document.getElementById('log-details-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeLogModal() {
            const modal = document.getElementById('log-details-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function escapeHtml(str) {
            if (typeof str !== 'string') return str;
            return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    </script>
@endsection
