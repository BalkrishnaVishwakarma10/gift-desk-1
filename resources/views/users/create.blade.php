@extends('layouts.app')

@section('page_title', 'Create User')
@section('page_subtitle', 'Register a new user profile and assign their role')

@section('page_actions')
    <a class="btn" href="{{ route('users.index') }}" style="display: inline-flex; align-items: center; gap: 6px;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Back to Users
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('users.store') }}" class="usr-wrap">
        @csrf

        {{-- Section 1: Account & Profile Details --}}
        <div class="card usr-card">
            <div class="usr-card-head">
                <div>
                    <h2 class="usr-card-title">Account Details</h2>
                    <p class="usr-card-sub">Fill in the registration profile and role to create a new user account.</p>
                </div>
                <span class="usr-id-pill" title="Assigned automatically on save">{{ $nextEmployeeId }}</span>
            </div>

            <div class="usr-grid">
                <div class="usr-field usr-span-4">
                    <label for="employee_id_preview">Employee ID</label>
                    <input id="employee_id_preview" type="text" value="{{ $nextEmployeeId }}" readonly class="usr-readonly usr-mono">
                    <span class="usr-hint">Auto-generated on save</span>
                </div>

                <div class="usr-field usr-span-5">
                    <label for="name">Full Name <span class="usr-req">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. John Doe">
                    @error('name') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-3">
                    <label for="is_active">Status <span class="usr-req">*</span></label>
                    <select id="is_active" name="is_active" required>
                        <option value="1" {{ old('is_active', '1') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('is_active') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="role">Role / Permission <span class="usr-req">*</span></label>
                    <select id="role" name="role" required>
                        <option value="">— Assign a role —</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="back_office" {{ old('role') === 'back_office' ? 'selected' : '' }}>Back Office</option>
                    </select>
                    @error('role') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="email">Email Address <span class="usr-req">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="e.g. john@example.com">
                    @error('email') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="phone">Mobile Number</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9876543210">
                    @error('phone') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="emergency_contact">Emergency Contact</label>
                    <input id="emergency_contact" type="text" name="emergency_contact" value="{{ old('emergency_contact') }}" placeholder="Name / mobile number">
                    @error('emergency_contact') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="date_of_birth">Date of Birth</label>
                    <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ today()->toDateString() }}">
                    @error('date_of_birth') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-4">
                    <label for="joining_date">Joining Date</label>
                    <input id="joining_date" type="date" name="joining_date" value="{{ old('joining_date', today()->toDateString()) }}">
                    @error('joining_date') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-12">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="2" placeholder="Full residential address">{{ old('address') }}</textarea>
                    @error('address') <span class="usr-err">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Section 2: Login Password --}}
        <div class="card usr-card">
            <div class="usr-card-head">
                <div>
                    <h3 class="usr-card-title">Account Password</h3>
                    <p class="usr-card-sub">Set the initial sign-in password for this user.</p>
                </div>
            </div>

            <div class="usr-grid">
                <div class="usr-field usr-span-6">
                    <label for="password">Password <span class="usr-req">*</span></label>
                    <input id="password" type="password" name="password" required placeholder="Min. 8 characters">
                    @error('password') <span class="usr-err">{{ $message }}</span> @enderror
                </div>

                <div class="usr-field usr-span-6">
                    <label for="password_confirmation">Confirm Password <span class="usr-req">*</span></label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="Repeat password">
                </div>
            </div>
        </div>

        <div class="usr-actions">
            <a class="btn" href="{{ route('users.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">Create User</button>
        </div>
    </form>

    <style>
        .usr-wrap {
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
        .usr-id-pill {
            font-family: 'IBM Plex Mono', monospace;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            background: #e6f4ec;
            color: #166534;
            border: 1px solid #c6e6d3;
            white-space: nowrap;
        }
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
        .usr-hint { font-size: 0.70rem; color: var(--color-muted); line-height: 1.2; }
        .usr-err { font-size: 0.73rem; color: var(--color-danger); line-height: 1.25; }
        .usr-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 10px;
            padding-top: 2px;
        }
        .usr-actions .btn { height: 36px; padding: 0 16px; font-size: 0.84rem; font-weight: 600; }
    </style>
@endsection
