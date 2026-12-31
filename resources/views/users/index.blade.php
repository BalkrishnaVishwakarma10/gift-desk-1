@extends('layouts.app')

@section('page_title', 'User Management')
@section('page_subtitle', 'Create, edit, delete users and manage their roles')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('users.create') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        Create User
    </a>
@endsection

@section('content')

    {{-- Filters --}}
    <div class="card" style="padding: 6px 12px; margin-bottom: 8px; border: 1.5px solid var(--color-border); background: var(--color-surface); border-radius: 8px;">
        <form method="GET" action="{{ route('users.index') }}" style="display: flex; gap: 8px; align-items: flex-end; flex-wrap: wrap; margin: 0;">
            <label style="flex: 1; min-width: 180px; max-width: 240px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Search</span>
                <div style="position:relative;">
                    <svg style="position:absolute;left:8px;top:50%;transform:translateY(-50%);color:var(--color-muted);pointer-events:none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Employee ID, name, email, mobile…" style="width: 100%; height: 30px; padding: 0 8px 0 28px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem;">
                </div>
            </label>
            <label style="flex: 1; min-width: 130px; max-width: 160px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Role</span>
                <select name="role" style="width: 100%; height: 30px; padding: 0 20px 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All roles</option>
                    <option value="admin"       {{ request('role') === 'admin'       ? 'selected' : '' }}>Admin</option>
                    <option value="back_office" {{ request('role') === 'back_office' ? 'selected' : '' }}>Back Office</option>
                </select>
            </label>
            <label style="flex: 1; min-width: 120px; max-width: 150px; display: flex; flex-direction: column; gap: 2px; font-size: 0.70rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; color: var(--color-muted);">
                <span>Status</span>
                <select name="status" style="width: 100%; height: 30px; padding: 0 20px 0 8px; border-radius: 5px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); box-sizing: border-box; font-size: 0.80rem; appearance: none; -webkit-appearance: none; background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E'); background-repeat: no-repeat; background-position: right 6px center; background-size: 11px;">
                    <option value="">All</option>
                    <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </label>
            <div style="display: flex; gap: 5px; align-items: center;">
                <button class="btn btn-primary" type="submit" style="height: 30px; padding: 0 12px; font-size: 0.80rem; font-weight: 600; border-radius: 5px;">Filter</button>
                <a class="btn" href="{{ route('users.index') }}" style="height: 30px; padding: 0 10px; font-size: 0.80rem; border-radius: 5px; border: 1px solid var(--color-border); color: var(--color-text); background: var(--color-surface);">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>All Users</h2>
            <p>{{ $users->total() }} users found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Employee ID</th>
                <th>User</th>
                <th>Mobile &amp; Emergency</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joining Date</th>
                <th>Last Login</th>
                <th>Created</th>
                <th style="text-align: right;">Action</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td style="white-space:nowrap;">
                        @if ($user->employee_id)
                            <span style="font-family:'IBM Plex Mono', monospace; font-weight:700; font-size:0.80rem; color:var(--color-brand-strong);">{{ $user->employee_id }}</span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            {{-- Avatar --}}
                            @if ($user->profile_image)
                                <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}"
                                     style="width:26px;height:26px;border-radius:50%;object-fit:cover;border:1px solid var(--color-border);">
                            @else
                                <div style="width:26px;height:26px;border-radius:50%;background:var(--color-brand-soft);color:var(--color-brand-strong);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;flex-shrink:0;">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <div>
                                    <strong style="font-size: 0.84rem;">{{ $user->name }}</strong>
                                    @if ($user->id === auth()->id())
                                        <span class="badge" style="margin-left:4px;font-size:.70rem;padding: 1px 4px;">You</span>
                                    @endif
                                </div>
                                <div class="muted" style="font-size:0.74rem;">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="font-size:0.82rem;">
                        <div>{{ $user->phone ?? '—' }}</div>
                        @if ($user->emergency_contact)
                            <div class="muted" style="font-size:0.71rem;">Emg: {{ $user->emergency_contact }}</div>
                        @endif
                    </td>
                    <td>
                        @php
                            $roleCls = match($user->role) {
                                'admin'       => 'badge-info',
                                'back_office' => 'badge-success',
                                default       => ''
                            };
                            $roleName = match($user->role) {
                                'admin'       => 'Admin',
                                'back_office' => 'Back Office',
                                default       => ucfirst(str_replace('_', ' ', (string) $user->role))
                            };
                        @endphp
                        <span class="badge {{ $roleCls }}">{{ $roleName }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $user->isActive() ? 'badge-success' : 'badge-danger' }}">
                            {{ $user->isActive() ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="muted" style="font-size:.78rem; white-space:nowrap;">{{ $user->joining_date ? $user->joining_date->format('d M Y') : '—' }}</td>
                    <td class="muted" style="font-size:.78rem;">
                        {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : '—' }}
                    </td>
                    <td class="muted" style="font-size:.78rem;">{{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}</td>
                    <td style="text-align: right;">
                        <div class="toolbar" style="justify-content: flex-end; gap: 4px;">
                            <a class="btn" href="{{ route('users.edit', $user) }}" style="height: 23px; padding: 0 6px; font-size: 0.75rem; border-radius: 4px; gap: 3px;">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
                                Edit
                            </a>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $user) }}"
                                      data-confirm="Delete user '{{ addslashes($user->name) }}'? This cannot be undone." style="display:inline-block; margin:0;">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger" type="submit" style="height: 23px; padding: 0 6px; font-size: 0.75rem; border-radius: 4px; gap: 3px;">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div class="empty">No users found.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;">{{ $users->links() }}</div>

@endsection
