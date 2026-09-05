@extends('layouts.guest')

@section('page_title', '')

@push('head')
<style>
    .guest-container {
        max-width: 520px !important;
    }
    .admin-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(47, 109, 79, 0.12);
        color: var(--color-brand-strong);
        border: 1px solid rgba(47, 109, 79, 0.25);
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .admin-security-note {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 12px;
        padding: 10px 14px;
        font-size: 0.82rem;
        color: #166534;
        margin-bottom: 16px;
        line-height: 1.45;
    }
    .admin-security-note svg {
        flex-shrink: 0;
        margin-top: 2px;
    }
    .token-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #047857;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 6px;
    }
    .role-preview-card {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 8px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.83rem;
        color: #475569;
    }
</style>
@endpush

@section('content')
    <div style="text-align: center; margin-bottom: 16px;">
        <span class="admin-badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            Secret Admin Portal
        </span>
        <h2 class="page-title" style="margin-top: 4px; font-size: 1.35rem;">Register New Administrator</h2>
        <p class="page-subtitle" style="margin-top: 4px; font-size: 0.84rem;">Direct registration for master control and administrative operations</p>
    </div>

    <div class="admin-security-note">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            <path d="m9 12 2 2 4-4"></path>
        </svg>
        <div>
            <strong>Authorized Setup URL Verified</strong>
            <div>This account will be provisioned with elevated <strong>Admin</strong> privileges. Keep your credentials secure.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.register.store', ['secret' => $secret]) }}" class="form-grid">
        @csrf
        <input type="hidden" name="admin_secret" value="{{ old('admin_secret', $secret) }}">

        <div class="grid grid-2">
            <label>
                <span>Full Name <span style="color: #dc2626;">*</span></span>
                <input class="@error('name') field-invalid @enderror" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. John Doe" required autofocus autocomplete="name">
                @error('name')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label>
                <span>Email Address <span style="color: #dc2626;">*</span></span>
                <input class="@error('email') field-invalid @enderror" type="email" name="email" value="{{ old('email') }}" placeholder="admin@plantsguru.com" required autocomplete="email">
                @error('email')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>

        <div class="grid grid-2">
            <label>
                <span>Phone Number</span>
                <input class="@error('phone') field-invalid @enderror" type="tel" name="phone" value="{{ old('phone') }}" placeholder="+91 98765 43210" autocomplete="tel">
                @error('phone')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label>
                <span>Warehouse Location</span>
                <select name="warehouse" class="@error('warehouse') field-invalid @enderror">
                    <option value="">All / Headquarter (Global)</option>
                    @if(isset($warehouses) && count($warehouses) > 0)
                        @foreach ($warehouses as $wh)
                            <option value="{{ $wh->name }}" @selected(old('warehouse') === $wh->name)>
                                {{ $wh->name }} {{ $wh->pin_code ? '(' . $wh->pin_code . ')' : '' }}
                            </option>
                        @endforeach
                    @endif
                </select>
                @error('warehouse')<small class="input-error">{{ $message }}</small>@enderror
            </label>
        </div>

        <div class="role-preview-card">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-weight: 600; color: #1e293b;">Assigned Role:</span>
                <span class="admin-badge" style="margin: 0;">Admin (Full Access)</span>
            </div>
            <span class="token-pill">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                Key Active
            </span>
        </div>

        <div class="grid grid-2">
            <label>
                <span>Password <span style="color: #dc2626;">*</span></span>
                <input class="@error('password') field-invalid @enderror" type="password" name="password" required autocomplete="new-password" placeholder="Minimum 8 characters">
                @error('password')<small class="input-error">{{ $message }}</small>@enderror
            </label>

            <label>
                <span>Confirm Password <span style="color: #dc2626;">*</span></span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" placeholder="Re-enter password">
            </label>
        </div>

        @error('admin_secret')
            <div class="error-list" style="margin-top: 6px;">
                {{ $message }}
            </div>
        @enderror

        <div class="toolbar" style="margin-top: 10px;">
            <button class="btn btn-primary" type="submit" style="gap: 8px; font-weight: 600;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <polyline points="16 11 18 13 22 9"></polyline>
                </svg>
                Complete Admin Registration
            </button>
            <a class="btn" href="{{ route('login') }}" style="margin-top: 4px;">
                Already have an account? Sign in
            </a>
        </div>
    </form>
@endsection
