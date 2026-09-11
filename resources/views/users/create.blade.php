@extends('layouts.app')

@section('page_title', 'Create User')
@section('page_subtitle', 'Add a new user account and assign their role')

@section('page_actions')
    <a class="btn" href="{{ route('users.index') }}" style="display: inline-flex; align-items: center; gap: 6px;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
        Back to Users
    </a>
@endsection

@section('content')
<style>
    .user-create-card {
        max-width: 820px;
        margin: 0 auto;
        background: #ffffff;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 24px 28px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .user-form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px 24px;
    }
    @media (max-width: 640px) {
        .user-form-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }
    .user-form-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .user-form-field label span {
        font-size: 0.86rem;
        font-weight: 600;
        color: var(--color-text);
    }
    .user-form-field input,
    .user-form-field select {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        border-radius: 8px;
        border: 1px solid var(--color-border);
        background: #ffffff;
        color: var(--color-text);
        font-size: 0.88rem;
        box-sizing: border-box;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }
    .user-form-field select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748B\' stroke-width=\'2\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpolyline points=\'6 9 12 15 18 9\'/%3E%3C/svg%3E');
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 14px;
        padding-right: 32px;
    }
    .user-form-field input:focus,
    .user-form-field select:focus {
        outline: none;
        border-color: var(--color-brand);
        box-shadow: 0 0 0 3px var(--color-brand-soft);
    }
</style>

<div class="user-create-card">
    <div class="section-head" style="margin: 0 0 22px 0; padding-bottom: 16px; border-bottom: 1px solid var(--color-border);">
        <div>
            <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--color-text); margin: 0 0 4px 0;">Account Details</h2>
            <p style="font-size: 0.86rem; color: var(--color-muted); margin: 0;">Fill in the information to create a new user account.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('users.store') }}">
        @csrf

        <div class="user-form-grid">
            {{-- Full Name --}}
            <div class="user-form-field">
                <label for="name">
                    <span>Full Name <span style="color: var(--color-danger); font-weight: 700;">*</span></span>
                </label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. John Doe">
                @error('name') <span class="input-error" style="font-size: 0.82rem; color: var(--color-danger); margin-top: 2px;">{{ $message }}</span> @enderror
            </div>

            {{-- Email Address --}}
            <div class="user-form-field">
                <label for="email">
                    <span>Email Address <span style="color: var(--color-danger); font-weight: 700;">*</span></span>
                </label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="e.g. john@example.com">
                @error('email') <span class="input-error" style="font-size: 0.82rem; color: var(--color-danger); margin-top: 2px;">{{ $message }}</span> @enderror
            </div>

            {{-- Phone Number --}}
            <div class="user-form-field">
                <label for="phone">
                    <span>Phone <span style="font-weight: 400; color: var(--color-muted);">(optional)</span></span>
                </label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="e.g. +91 98765 43210">
                @error('phone') <span class="input-error" style="font-size: 0.82rem; color: var(--color-danger); margin-top: 2px;">{{ $message }}</span> @enderror
            </div>

            {{-- Role / Permission --}}
            <div class="user-form-field">
                <label for="role">
                    <span>Role / Permission <span style="color: var(--color-danger); font-weight: 700;">*</span></span>
                </label>
                <select id="role" name="role" required>
                    <option value="">— Assign a role —</option>
                    <option value="admin"   {{ old('role') === 'admin'   ? 'selected' : '' }}>Admin — Full system access</option>
                    <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>Manager — Manage orders & projects</option>
                    <option value="user"    {{ old('role') === 'user'    ? 'selected' : '' }}>User — View & basic actions only</option>
                </select>
                @error('role') <span class="input-error" style="font-size: 0.82rem; color: var(--color-danger); margin-top: 2px;">{{ $message }}</span> @enderror
            </div>

            {{-- Password --}}
            <div class="user-form-field">
                <label for="password">
                    <span>Password <span style="color: var(--color-danger); font-weight: 700;">*</span></span>
                </label>
                <input type="password" id="password" name="password" required placeholder="Min. 8 characters">
                @error('password') <span class="input-error" style="font-size: 0.82rem; color: var(--color-danger); margin-top: 2px;">{{ $message }}</span> @enderror
            </div>

            {{-- Confirm Password --}}
            <div class="user-form-field">
                <label for="password_confirmation">
                    <span>Confirm Password <span style="color: var(--color-danger); font-weight: 700;">*</span></span>
                </label>
                <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Repeat password">
            </div>
        </div>

        <div style="margin-top: 28px; padding-top: 20px; border-top: 1px solid var(--color-border); display: flex; align-items: center; gap: 12px;">
            <button class="btn btn-primary" type="submit" style="display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 18px; font-weight: 600; border-radius: 8px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                Create User
            </button>
            <a class="btn" href="{{ route('users.index') }}" style="display: inline-flex; align-items: center; height: 38px; padding: 0 16px; border-radius: 8px; border: 1px solid var(--color-border); color: var(--color-text); text-decoration: none; font-weight: 500; background: var(--color-surface);">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
