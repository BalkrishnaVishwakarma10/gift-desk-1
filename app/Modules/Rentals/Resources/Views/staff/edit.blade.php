@extends('layouts.app')

@section('page_title', 'Edit Field Staff')
@section('page_subtitle', ($staff->employee_id ? $staff->employee_id.' · ' : '').$staff->name)

@section('page_actions')
    <a class="btn" href="{{ route('rentals.staff.index') }}">← Field Staff</a>
@endsection

@section('content')
    <div class="stf-edit-wrap">
        <div class="card stf-card">
            <div class="stf-card-head">
                <div>
                    <h3 class="stf-card-title">Staff Registration &amp; Profile</h3>
                    <div class="stf-card-sub">Update personal details, status, and contact information</div>
                </div>
                <span class="badge {{ $staff->isActive() ? 'badge-success' : 'badge-danger' }}">
                    {{ $staff->isActive() ? 'Active' : 'Inactive' }}
                </span>
            </div>

            <form method="POST" action="{{ route('rentals.staff.update', $staff) }}">
                @csrf
                @method('PUT')

                <div class="stf-grid">
                    <div class="stf-field stf-span-4">
                        <label for="employee_id_preview">Employee ID</label>
                        <input id="employee_id_preview" type="text" value="{{ $staff->employee_id ?: 'Auto-assign on save' }}" readonly class="stf-readonly stf-mono">
                    </div>

                    <div class="stf-field stf-span-5">
                        <label for="name">Full Name <span class="stf-req">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name', $staff->name) }}" required>
                        @error('name') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-3">
                        <label for="is_active">Status <span class="stf-req">*</span></label>
                        <select id="is_active" name="is_active" required>
                            <option value="1" {{ (string) old('is_active', $staff->isActive() ? '1' : '0') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ (string) old('is_active', $staff->isActive() ? '1' : '0') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                        @error('is_active') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="role">Role <span class="stf-req">*</span></label>
                        <select id="role" name="role" required>
                            <option value="field_staff" {{ old('role', $staff->role) === 'field_staff' ? 'selected' : '' }}>Field Staff</option>
                            <option value="back_office" {{ old('role', $staff->role) === 'back_office' ? 'selected' : '' }}>Back Office</option>
                            <option value="admin" {{ old('role', $staff->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        @error('role') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="email">Email (Login ID) <span class="stf-req">*</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email', $staff->email) }}" required>
                        @error('email') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="phone">Mobile Number</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $staff->phone) }}">
                        @error('phone') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="emergency_contact">Emergency Contact</label>
                        <input id="emergency_contact" type="text" name="emergency_contact" value="{{ old('emergency_contact', $staff->emergency_contact) }}" placeholder="Name / mobile number">
                        @error('emergency_contact') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="date_of_birth">Date of Birth</label>
                        <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $staff->date_of_birth?->format('Y-m-d')) }}" max="{{ today()->toDateString() }}">
                        @error('date_of_birth') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-4">
                        <label for="joining_date">Joining Date</label>
                        <input id="joining_date" type="date" name="joining_date" value="{{ old('joining_date', $staff->joining_date?->format('Y-m-d')) }}">
                        @error('joining_date') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-12">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2" placeholder="Full residential address">{{ old('address', $staff->address) }}</textarea>
                        @error('address') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div style="margin-top:16px; padding-top:12px; border-top:1px solid #eef1f4; display:flex; justify-content:flex-end; gap:10px;">
                    <a class="btn" href="{{ route('rentals.staff.index') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">Save Changes</button>
                </div>
            </form>
        </div>

        <div class="card stf-card">
            <div class="stf-card-head">
                <div>
                    <h3 class="stf-card-title">Reset Password</h3>
                    <div class="stf-card-sub">Only fill this out to change the staff member's login password</div>
                </div>
            </div>

            <form method="POST" action="{{ route('rentals.staff.update', $staff) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="form_section" value="password">

                <div class="stf-grid">
                    <div class="stf-field stf-span-6">
                        <label for="password">New Password</label>
                        <input id="password" type="password" name="password" placeholder="Min. 8 characters" required>
                        @error('password') <span class="stf-err">{{ $message }}</span> @enderror
                    </div>

                    <div class="stf-field stf-span-6">
                        <label for="password_confirmation">Confirm Password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repeat password" required>
                    </div>
                </div>

                <div style="margin-top:16px; display:flex; justify-content:flex-end;">
                    <button class="btn btn-primary" type="submit">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .stf-edit-wrap {
            width: 100%;
            max-width: 780px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .stf-card { padding: 18px 22px; }
        .stf-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding-bottom: 12px;
            margin-bottom: 16px;
            border-bottom: 1px solid #eef1f4;
        }
        .stf-card-title { margin: 0; font-size: 0.94rem; font-weight: 700; color: var(--color-text); line-height: 1.3; }
        .stf-card-sub { font-size: 0.76rem; color: var(--color-muted); margin-top: 2px; line-height: 1.35; }
        .stf-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 14px 14px;
            align-items: start;
        }
        .stf-span-3 { grid-column: span 3; }
        .stf-span-4 { grid-column: span 4; }
        .stf-span-5 { grid-column: span 5; }
        .stf-span-6 { grid-column: span 6; }
        .stf-span-12 { grid-column: span 12; }
        @media (max-width: 720px) {
            .stf-span-3, .stf-span-4, .stf-span-5, .stf-span-6 { grid-column: span 12; }
        }
        .stf-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
        .stf-field label {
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
        .stf-req { color: var(--color-danger); font-weight: 700; line-height: 1; }
        .stf-field input, .stf-field select, .stf-field textarea {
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
        .stf-field input, .stf-field select {
            height: 36px;
            padding: 0 11px;
            line-height: 1.3;
        }
        .stf-field textarea { padding: 8px 11px; min-height: 64px; resize: vertical; line-height: 1.45; }
        .stf-field select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 30px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23475569' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            cursor: pointer;
        }
        .stf-field input:focus, .stf-field select:focus, .stf-field textarea:focus {
            outline: none;
            background-color: #fff;
            border-color: var(--color-brand);
            box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
        }
        .stf-readonly {
            background-color: #eef1f4 !important;
            color: #475569 !important;
            cursor: not-allowed;
        }
        .stf-mono { font-family: 'IBM Plex Mono', monospace !important; font-weight: 700; }
        .stf-err { font-size: 0.73rem; color: var(--color-danger); line-height: 1.25; }
    </style>
@endsection
