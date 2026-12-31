@extends('layouts.app')

@section('page_title', 'Edit User')
@section('page_subtitle', ($user->employee_id ? $user->employee_id.' · ' : '').$user->name)

@section('page_actions')
    <a class="btn" href="{{ route('users.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Back to Users
    </a>
@endsection

@section('content')
    <div class="usr-edit-wrap">
        {{-- Profile & Role Details --}}
        <div class="card usr-card">
            <div class="usr-card-head">
                <div>
                    <h2 class="usr-card-title">Account Details</h2>
                    <p class="usr-card-sub">Modify the user's profile, role, and active status.</p>
                </div>
                <span class="badge {{ $user->isActive() ? 'badge-success' : 'badge-danger' }}">
                    {{ $user->isActive() ? 'Active' : 'Inactive' }}
                </span>
            </div>

            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')

                <div class="usr-grid">
                    <div class="usr-field usr-span-4">
                        <label for="employee_id_preview">Employee ID</label>
                        <input id="employee_id_preview" type="text" value="{{ $user->employee_id ?: 'Auto-assign on save' }}" readonly class="usr-readonly usr-mono">
                    </div>

                    <div class="usr-field usr-span-5">
                        <label for="name">Full Name <span class="usr-req">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-3">
                        <label for="is_active">Status <span class="usr-req">*</span></label>
                        <select id="is_active" name="is_active" required>
                            <option value="1" {{ (string) old('is_active', $user->isActive() ? '1' : '0') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (string) old('is_active', $user->isActive() ? '1' : '0') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('is_active') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="role">Role / Permission <span class="usr-req">*</span></label>
                        <select id="role" name="role" required>
                            <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="back_office" {{ old('role', $user->role) === 'back_office' ? 'selected' : '' }}>Back Office</option>
                        </select>
                        @error('role') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="email">Email Address <span class="usr-req">*</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="phone">Mobile Number</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}">
                        @error('phone') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="emergency_contact">Emergency Contact</label>
                        <input id="emergency_contact" type="text" name="emergency_contact" value="{{ old('emergency_contact', $user->emergency_contact) }}" placeholder="Name / mobile number">
                        @error('emergency_contact') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="date_of_birth">Date of Birth</label>
                        <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}">
                        @error('date_of_birth') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-4">
                        <label for="joining_date">Joining Date</label>
                        <input id="joining_date" type="date" name="joining_date" value="{{ old('joining_date', $user->joining_date?->format('Y-m-d')) }}">
                        @error('joining_date') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-12">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2" placeholder="Full residential address">{{ old('address', $user->address) }}</textarea>
                        @error('address') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div style="margin-top:16px; padding-top:12px; border-top:1px solid #eef1f4; display:flex; justify-content:flex-end; gap:10px;">
                    <a class="btn" href="{{ route('users.index') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">Save Changes</button>
                </div>
            </form>
        </div>

        {{-- Reset Password --}}
        <div class="card usr-card">
            <div class="usr-card-head">
                <div>
                    <h3 class="usr-card-title">Reset Password</h3>
                    <p class="usr-card-sub">Only fill this out to change the user's login password.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_section" value="password">

                <div class="usr-grid">
                    <div class="usr-field usr-span-6">
                        <label for="password">New Password</label>
                        <input id="password" type="password" name="password" placeholder="Min. 8 characters" required>
                        @error('password') <span class="usr-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="usr-field usr-span-6">
                        <label for="password_confirmation">Confirm New Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repeat new password" required>
                    </div>
                </div>

                <div style="margin-top:16px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div class="muted" style="font-size:0.76rem;">
                        Last Login: {{ $user->last_login_at ? $user->last_login_at->format('d M Y, H:i') : 'Never' }}
                        · Created: {{ $user->created_at ? $user->created_at->format('d M Y') : '—' }}
                    </div>
                    <button class="btn btn-primary" type="submit">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .usr-edit-wrap {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .usr-card { padding: 18px 22px; }
        .usr-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid #eef1f4;
        }
        .usr-card-title { margin: 0; font-size: 0.96rem; font-weight: 700; color: var(--color-text); line-height: 1.3; }
        .usr-card-sub { margin: 2px 0 0; font-size: 0.76rem; color: var(--color-muted); line-height: 1.35; }
        .usr-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 14px 14px;
            align-items: start;
        }
        .usr-span-3 { grid-column: span 3; }
        .usr-span-4 { grid-column: span 4; }
        .usr-span-5 { grid-column: span 5; }
        .usr-span-6 { grid-column: span 6; }
        .usr-span-12 { grid-column: span 12; }
        @media (max-width: 720px) {
            .usr-span-3, .usr-span-4, .usr-span-5, .usr-span-6 { grid-column: span 12; }
        }
        .usr-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
        .usr-field label {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            gap: 3px;
            font-size: 0.77rem;
            font-weight: 600;
            line-height: 1.25;
            color: var(--color-text);
            margin: 0;
            white-space: nowrap;
        }
        .usr-req { color: var(--color-danger); font-weight: 700; line-height: 1; }
        .usr-field input, .usr-field select, .usr-field textarea {
            width: 100%;
            box-sizing: border-box;
            margin: 0;
            border-radius: 7px;
            border: 1px solid #d5dbe1;
            background-color: #f8fafc;
            color: var(--color-text);
            font-size: 0.84rem;
            font-family: inherit;
            transition: border-color 140ms ease, background-color 140ms ease, box-shadow 140ms ease;
        }
        .usr-field input, .usr-field select {
            height: 36px;
            padding: 0 11px;
            line-height: 1.3;
        }
        .usr-field textarea { padding: 8px 11px; min-height: 64px; resize: vertical; line-height: 1.45; }
        .usr-field select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 30px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
        }
        .usr-field input:focus, .usr-field select:focus, .usr-field textarea:focus {
            outline: none;
            background-color: #fff;
            border-color: var(--color-brand);
            box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
        }
        .usr-readonly {
            background-color: #eef1f4 !important;
            color: #475569 !important;
            cursor: not-allowed;
        }
        .usr-mono { font-family: 'IBM Plex Mono', monospace !important; font-weight: 700; }
        .usr-err { font-size: 0.73rem; color: var(--color-danger); line-height: 1.25; }
    </style>
@endsection
