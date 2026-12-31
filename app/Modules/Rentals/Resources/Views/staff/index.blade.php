@extends('layouts.app')

@section('page_title', 'Field Staff')
@section('page_subtitle', 'Manage gardeners and field staff profiles for Rental Desk visits')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('rentals.staff.create') }}">+ Add Field Staff</a>
@endsection

@section('content')
    <div class="card" style="padding:10px 12px; margin-bottom:12px;">
        <form method="GET" action="{{ route('rentals.staff.index') }}" style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin:0;">
            <label style="flex:1; min-width:200px; max-width:340px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Employee ID, name, email, or mobile…" style="height:34px; padding:0 10px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
            </label>
            <label style="min-width:140px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Role</span>
                <select name="role" style="height:34px; padding:0 8px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
                    <option value="field_staff" {{ $roleFilter === 'field_staff' ? 'selected' : '' }}>Field Staff</option>
                    <option value="back_office" {{ $roleFilter === 'back_office' ? 'selected' : '' }}>Back Office</option>
                    <option value="admin" {{ $roleFilter === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="all" {{ $roleFilter === 'all' ? 'selected' : '' }}>All Roles</option>
                </select>
            </label>
            <label style="min-width:130px; display:flex; flex-direction:column; gap:3px; font-size:0.72rem; font-weight:700; text-transform:uppercase; color:var(--color-muted);">
                <span>Status</span>
                <select name="status" style="height:34px; padding:0 8px; border-radius:6px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.82rem;">
                    <option value="">All</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit" style="height:34px;">Apply</button>
            <a class="btn" href="{{ route('rentals.staff.index') }}" style="height:34px;">Reset</a>
        </form>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Staff Member</th>
                    <th>Role</th>
                    <th>Mobile &amp; Emergency</th>
                    <th>Joining Date</th>
                    <th>Status</th>
                    <th>Sites</th>
                    <th>Today / Late</th>
                    <th>Done (Mo)</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $member)
                    <tr>
                        <td style="white-space:nowrap;">
                            @if ($member->employee_id)
                                <span style="font-family:'IBM Plex Mono', monospace; font-weight:700; font-size:0.80rem; color:var(--color-brand-strong);">
                                    {{ $member->employee_id }}
                                </span>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div style="display:flex; align-items:center; gap:9px;">
                                <span style="width:28px; height:28px; border-radius:999px; background:var(--color-brand-soft); color:var(--color-brand-strong); font-weight:700; font-size:0.76rem; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    {{ strtoupper(substr($member->name, 0, 1)) }}
                                </span>
                                <div>
                                    <div style="font-weight:600; font-size:0.85rem;">{{ $member->name }}</div>
                                    <div class="muted" style="font-size:0.74rem;">{{ $member->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @php
                                $rCls = match($member->role) {
                                    'admin' => 'badge-info',
                                    'back_office' => 'badge-success',
                                    default => '',
                                };
                                $rLabel = match($member->role) {
                                    'admin' => 'Admin',
                                    'back_office' => 'Back Office',
                                    'field_staff' => 'Field Staff',
                                    default => ucfirst(str_replace('_', ' ', (string) $member->role)),
                                };
                            @endphp
                            <span class="badge {{ $rCls }}">{{ $rLabel }}</span>
                        </td>
                        <td style="font-size:0.82rem;">
                            @if ($member->phone)
                                <div><a href="tel:{{ $member->phone }}" style="color:var(--color-brand); font-weight:600;">{{ $member->phone }}</a></div>
                            @else
                                <div class="muted">—</div>
                            @endif
                            @if ($member->emergency_contact)
                                <div class="muted" style="font-size:0.71rem;">Emg: {{ $member->emergency_contact }}</div>
                            @endif
                        </td>
                        <td style="white-space:nowrap; font-size:0.82rem;">
                            {{ $member->joining_date ? $member->joining_date->format('d M Y') : '—' }}
                        </td>
                        <td>
                            <span class="badge {{ $member->isActive() ? 'badge-success' : 'badge-danger' }}">
                                {{ $member->isActive() ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ $member->sites_count }}</td>
                        <td style="white-space:nowrap;">
                            <span>{{ $member->today_count }}</span>
                            <span class="muted">/</span>
                            @if ($member->overdue_count > 0)
                                <span class="badge badge-danger">{{ $member->overdue_count }}</span>
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                        <td>{{ $member->done_month_count }}</td>
                        <td style="text-align:right; white-space:nowrap;">
                            <div class="toolbar" style="justify-content:flex-end; gap:5px;">
                                <a class="btn" href="{{ route('rentals.visits.index', ['staff_id' => $member->id]) }}" style="height:26px; padding:0 8px; font-size:0.75rem;">Visits</a>
                                <a class="btn" href="{{ route('rentals.staff.edit', $member) }}" style="height:26px; padding:0 8px; font-size:0.75rem;">Edit</a>
                                <form method="POST" action="{{ route('rentals.staff.destroy', $member) }}" data-confirm="Delete field staff '{{ addslashes($member->name) }}'?" style="margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit" style="height:26px; padding:0 8px; font-size:0.75rem;">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align:center; padding:26px;" class="muted">
                            No staff members found. <a href="{{ route('rentals.staff.create') }}" style="color:var(--color-brand); font-weight:600;">Add your first staff member</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $staff->links() }}</div>
@endsection
