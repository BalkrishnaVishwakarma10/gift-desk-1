<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --color-ink: #101826;
            --color-canvas: #f1f3f6;
            --color-surface: #ffffff;
            --color-surface-alt: #f7f8fa;
            --color-text: #101826;
            --color-muted: #5b6b7c;
            --color-brand: #2f6d4f;
            --color-brand-strong: #234f3a;
            --color-brand-soft: #e6f0ea;
            --color-border: #e1e5ea;
            --color-danger: #b3261e;
            --color-danger-soft: #fbeae8;
            --color-warning: #8a5b00;
            --color-warning-soft: #fcf1da;
            --color-info: #1d4ed8;
            --color-info-soft: #e7eefc;
            --color-success: #1f7a4c;
            --radius-app: 14px;
        }

        /* Legacy variable names kept for backward compatibility with any inline styles. */
        :root {
            --border: #e1e5ea;
            --text: #101826;
            --muted: #5b6b7c;
            --brand: #2f6d4f;
            --surface: #ffffff;
            --radius: 14px;
        }

        @layer base {
            * { box-sizing: border-box; }
            html {
                font-size: 13.5px;
                -webkit-font-smoothing: antialiased;
                -moz-osx-font-smoothing: grayscale;
            }
            html, body { margin: 0; padding: 0; }
            body {
                font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif;
                background: var(--color-canvas);
                color: var(--color-text);
            }
            a { color: inherit; text-decoration: none; }
             ::selection {
                background: #1e1f1f89;
                color: #ffffff;
            }
            ::-moz-selection {
                background: #1e1f1f89;
                color: #ffffff;
            }
        }

        @layer components {
            .topnav {
                @apply sticky top-0 z-50;
                background: var(--color-ink);
            }

            /* ── Profile Dropdown ─────────────────────── */
            .profile-menu { @apply relative; }
            .profile-trigger {
                @apply inline-flex items-center gap-2 px-3 h-16 text-sm font-medium cursor-pointer border-none;
                background: transparent;
                color: rgba(255,255,255,0.68);
                transition: color 140ms ease;
            }
            .profile-trigger:hover { color: #fff; }
            .profile-avatar {
                @apply flex items-center justify-center w-8 h-8 rounded-full font-bold text-xs shrink-0;
                background: var(--color-brand);
                color: #fff;
            }
            .profile-avatar img { @apply w-8 h-8 rounded-full object-cover; }
            .profile-chevron { transition: transform 200ms ease; }
            .profile-menu.is-open .profile-chevron { transform: rotate(180deg); }
            .profile-dropdown {
                @apply absolute right-0 top-full hidden min-w-52 rounded-2xl border py-2 z-50;
                background: var(--color-surface);
                border-color: var(--color-border);
                box-shadow: 0 12px 40px rgba(16,24,38,.16);
                margin-top: 6px;
            }
            .profile-menu.is-open .profile-dropdown { display: block; }
            .profile-dropdown-header {
                @apply px-4 py-3 border-b;
                border-color: var(--color-border);
            }
            .profile-dropdown-name  { @apply font-semibold text-sm; color: var(--color-text); }
            .profile-dropdown-email { @apply text-xs mt-0.5; color: var(--color-muted); }
            .profile-dropdown-role  {
                @apply inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold mt-1.5;
                background: var(--color-brand-soft);
                color: var(--color-brand-strong);
            }
            .drop-item {
                @apply flex items-center gap-3 px-4 py-2.5 text-sm font-medium w-full text-left;
                color: var(--color-text);
                transition: background 120ms ease;
                text-decoration: none;
                border: none;
                background: transparent;
                cursor: pointer;
            }
            .drop-item:hover { background: var(--color-surface-alt); }
            .drop-item svg { color: var(--color-muted); flex-shrink:0; }
            .drop-divider { @apply border-t my-1; border-color: var(--color-border); }
            .drop-item-danger { color: var(--color-danger); }
            .drop-item-danger svg { color: var(--color-danger); }
            .drop-section-label {
                @apply px-4 pt-2 pb-1 text-xs font-semibold uppercase tracking-wider;
                color: var(--color-muted);
            }
            .topnav-inner {
                @apply mx-auto flex items-center gap-6 px-6;
                max-width: 1500px;
                height: 52px;
            }
            .brand { @apply inline-flex items-center gap-2 font-semibold text-white shrink-0; font-size: 0.98rem; }
            .brand-mark {
                @apply flex items-center justify-center w-7 h-7 rounded-lg shrink-0;
                background: var(--color-brand);
            }
            .topnav-links { @apply hidden md:flex items-center gap-1 flex-1; }
            .nav-link {
                @apply inline-flex items-center gap-1.5 px-3 h-[52px] text-xs font-medium border-b-2 border-transparent;
                color: rgba(255,255,255,0.68);
                transition: color 140ms ease, border-color 140ms ease;
            }
            .nav-link.active, .nav-link:hover { color: #fff; border-color: var(--color-brand); }
            .topnav-user { @apply hidden md:flex items-center gap-1; }
            .nav-toggle {
                @apply md:hidden ml-auto inline-flex items-center justify-center w-8 h-8 rounded-lg;
                color: #fff;
                background: rgba(255,255,255,0.08);
            }
            .mobile-nav {
                @apply md:hidden hidden flex-col gap-0.5 px-4 pb-3;
                background: var(--color-ink);
                border-top: 1px solid rgba(255,255,255,0.08);
            }
            .mobile-nav.is-open { @apply flex; }
            .mobile-nav .nav-link { @apply h-10 border-b-0 border-l-2 pl-3 rounded-md; }
            .mobile-nav .nav-link.active, .mobile-nav .nav-link:hover { background: rgba(255,255,255,0.06); }

            .content { @apply px-5 pt-2 pb-4; }
            .page { max-width: 1500px; @apply mx-auto; }
            .topbar { @apply flex items-center justify-between gap-2 mb-1.5 flex-wrap; }
            .page-title { @apply m-0 font-bold; font-size: 1.15rem; letter-spacing: -0.01em; line-height: 1.2; }
            .page-subtitle { @apply mt-0.5 mb-0 text-xs; color: var(--color-muted); line-height: 1.2; }
            .toolbar { @apply flex gap-1.5 flex-wrap items-center; }

            .btn {
                @apply inline-flex items-center gap-1.5 border px-3 py-1.5 rounded-lg font-medium text-xs cursor-pointer;
                background: var(--color-surface);
                border-color: var(--color-border);
                color: var(--color-text);
                transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
            }
            .btn:hover { background: var(--color-surface-alt); }
            .btn-primary { background: var(--color-brand); border-color: var(--color-brand); @apply text-white; }
            .btn-primary:hover { background: var(--color-brand-strong); border-color: var(--color-brand-strong); }
            .btn-danger { background: var(--color-danger-soft); border-color: var(--color-danger-soft); color: var(--color-danger); }
            .btn-danger:hover { @apply opacity-90; }

            .card {
                @apply border rounded-xl;
                background: var(--color-surface);
                border-color: var(--color-border);
            }
            .card-pad { @apply p-3.5; }
            .grid { @apply grid gap-3; }
            .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .metric { @apply grid gap-1.5; }
            .metric-label { color: var(--color-muted); font-size: 0.78rem; font-weight: 500; }
            .metric-value { @apply font-semibold; font-size: 1.45rem; font-family: "IBM Plex Mono", monospace; }
            .metric-note { color: var(--color-muted); font-size: 0.76rem; }
            .section-head { @apply flex items-center justify-between gap-3; margin: 8px 0 5px; }
            .section-head h2 { @apply m-0 font-bold; font-size: 0.95rem; }
            .section-head p { @apply m-0; color: var(--color-muted); font-size: .78rem; }
            .table-wrap { @apply overflow-x-auto; min-height: 380px; }
            table { @apply w-full border-collapse; min-width: 720px; font-size: 0.84rem; }
            th, td {
                @apply px-2.5 py-1.5 text-left border-b;
                border-color: var(--color-border);
                vertical-align: middle;
            }
            th {
                color: var(--color-muted);
                font-size: 0.75rem;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: .03em;
                background: var(--color-surface-alt);
                white-space: nowrap;
            }
            td {
                font-size: 0.84rem;
                line-height: 1.3;
            }
            tbody tr:hover {
                background-color: rgba(0, 0, 0, 0.015);
            }
            .badge {
                @apply inline-flex items-center px-1.5 py-0.5 rounded font-semibold;
                font-size: 0.72rem;
                background: var(--color-surface-alt);
                color: var(--color-muted);
                line-height: 1.2;
                letter-spacing: 0.01em;
            }
            .badge-success { background: var(--color-brand-soft); color: var(--color-brand-strong); }
            .badge-warning { background: var(--color-warning-soft); color: var(--color-warning); }
            .badge-info { background: var(--color-info-soft); color: var(--color-info); }
            .badge-danger { background: var(--color-danger-soft); color: var(--color-danger); }
            .badge-secondary { background: var(--color-surface-alt); color: var(--color-muted); }

            table input[type="checkbox"] {
                @apply w-3.5 h-3.5 rounded cursor-pointer;
                accent-color: var(--color-brand);
                vertical-align: middle;
            }
            .options-trigger {
                padding: 2px 6px !important;
                font-size: 0.74rem !important;
                height: 23px !important;
                line-height: 1 !important;
                border-radius: 4px !important;
            }
            .dropdown-menu {
                min-width: 150px !important;
                border-radius: 6px !important;
            }
            .dropdown-item {
                padding: 6px 10px !important;
                font-size: 0.81rem !important;
            }
            .courier-pill-group {
                display: inline-flex;
                align-items: center;
                gap: 2px;
                padding: 2px;
                height: 30px;
                background: var(--color-surface-alt);
                border: 1px solid var(--color-border);
                border-radius: 6px;
                flex-wrap: wrap;
            }
            .courier-pill-btn {
                height: 24px;
                padding: 0 10px;
                border-radius: 4px;
                border: none;
                background: transparent;
                color: var(--color-muted);
                font-size: 0.78rem;
                font-weight: 600;
                font-family: inherit;
                cursor: pointer;
                white-space: nowrap;
                display: inline-flex;
                align-items: center;
                transition: background-color 140ms ease, color 140ms ease, box-shadow 140ms ease;
            }
            .courier-pill-btn:hover {
                color: var(--color-text);
                background: rgba(255, 255, 255, 0.75);
            }
            .courier-pill-btn.is-active {
                background: var(--color-brand);
                color: #ffffff;
                box-shadow: 0 1px 2px rgba(16, 24, 38, 0.12);
            }
            .form-grid { @apply grid gap-3.5; }
            label { @apply grid gap-1.5 font-medium; font-size: .92rem; }
            input, select, textarea {
                @apply w-full rounded-lg border px-3.5 py-2.5;
                border-color: var(--color-border);
                background: #fff;
                color: var(--color-text);
                font: inherit;
            }
            input:focus, select:focus, textarea:focus {
                outline: 2px solid var(--color-brand-soft);
                border-color: var(--color-brand);
            }
            textarea { min-height: 120px; resize: vertical; }
            .flash {
                @apply px-3.5 py-3 rounded-lg mb-4 text-sm;
                background: var(--color-info-soft);
                color: var(--color-info);
                border: 1px solid rgba(29, 78, 216, 0.18);
            }
            .muted { color: var(--color-muted); }
            .empty { @apply p-7 text-center text-sm; color: var(--color-muted); }
            .stack { @apply grid gap-3.5; }
            .page { max-width: 1500px; @apply mx-auto; }
            .chart-box { @apply relative; min-height: 240px; }
            .input-error { color: var(--color-danger); font-size: .82rem; }
            .field-invalid { border-color: var(--color-danger) !important; background: var(--color-danger-soft); }

            /* ── Toast Notifications (Bottom Right Popup) ───── */
            #toast-container {
                position: fixed;
                bottom: 24px;
                right: 24px;
                z-index: 99999;
                display: flex;
                flex-direction: column-reverse;
                gap: 10px;
                max-width: 380px;
                width: calc(100vw - 48px);
                pointer-events: none;
            }
            .toast-item {
                pointer-events: auto;
                display: flex;
                align-items: flex-start;
                gap: 10px;
                padding: 12px 16px;
                border-radius: 10px;
                background: #ffffff;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 4px 10px rgba(0, 0, 0, 0.04);
                border: 1px solid var(--color-border);
                font-size: 0.88rem;
                line-height: 1.45;
                color: var(--color-text);
                transform: translateY(20px) scale(0.95);
                opacity: 0;
                transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;
            }
            .toast-item.toast-show {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
            .toast-item.toast-hide {
                transform: translateY(12px) scale(0.95);
                opacity: 0;
            }
            .toast-item.toast-success {
                border-left: 4px solid var(--color-brand, #10b981);
                background: #f0fdf4;
                color: #14532d;
                border-color: #bbf7d0;
            }
            .toast-item.toast-warning {
                border-left: 4px solid #f59e0b;
                background: #fffbeb;
                color: #78350f;
                border-color: #fef3c7;
            }
            .toast-item.toast-danger, .toast-item.toast-error {
                border-left: 4px solid #ef4444;
                background: #fef2f2;
                color: #7f1d1d;
                border-color: #fecaca;
            }
            .toast-item.toast-info {
                border-left: 4px solid #3b82f6;
                background: #eff6ff;
                color: #1e3a8a;
                border-color: #bfdbfe;
            }
            .toast-icon { flex-shrink: 0; font-size: 1.05rem; margin-top: 1px; }
            .toast-body { flex: 1; word-break: break-word; font-weight: 500; }
            .toast-close {
                flex-shrink: 0;
                background: none;
                border: none;
                color: currentColor;
                opacity: 0.5;
                cursor: pointer;
                font-size: 1.2rem;
                line-height: 1;
                padding: 0 2px;
                transition: opacity 0.15s ease;
            }
            .toast-close:hover { opacity: 1; }
        }

        @media (max-width: 768px) {
            .content { padding: 18px; }
            .grid-4, .grid-3, .grid-2 { grid-template-columns: 1fr; }
            .topbar { flex-direction: column; align-items: stretch; }
            .toolbar { width: 100%; }
            .btn { width: 100%; justify-content: center; }
        }
    </style>
    @stack('head')
</head>
<body>
@php
    $isRentalDesk = request()->routeIs('rentals.*');
    $deskUser = auth()->user();
@endphp
<header class="topnav">
    <div class="topnav-inner">
        <a class="brand" href="{{ $deskUser?->isFieldStaff() ? route('rentals.my-visits') : ($isRentalDesk ? route('rentals.dashboard') : route('dashboard')) }}">
            <span class="brand-mark">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5c-2.5-1.5-4.5-4-4.5-6.5 0-1.5 1-2.5 2.5-2.5 1.5 0 2 3.5 2 9z"/><path d="M12 20.5c2.5-1.5 4.5-4 4.5-6.5 0-1.5-1-2.5-2.5-2.5-1.5 0-2 3.5-2 9z"/></svg>
            </span>
            <span>{{ $isRentalDesk ? 'Rental Desk' : config('app.name') }}</span>
        </a>

        <nav class="topnav-links">
            @if($deskUser?->isFieldStaff())
                <a class="nav-link {{ request()->routeIs('rentals.my-visits') || request()->routeIs('rentals.visits.*') ? 'active' : '' }}" href="{{ route('rentals.my-visits') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                    My Visits
                </a>
            @elseif($isRentalDesk)
                {{-- Dedicated Rental Desk Navigation (separated from Gift Desk) --}}
                <a class="nav-link {{ request()->routeIs('rentals.dashboard') ? 'active' : '' }}" href="{{ route('rentals.dashboard') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                    Dashboard
                </a>
                <a class="nav-link {{ request()->routeIs('rentals.sites.*') ? 'active' : '' }}" href="{{ route('rentals.sites.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-4a3 3 0 0 1 6 0v4"/></svg>
                    Sites
                </a>
                <a class="nav-link {{ request()->routeIs('rentals.visits.*') || request()->routeIs('rentals.my-visits') ? 'active' : '' }}" href="{{ route('rentals.visits.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    Visits
                </a>
                @if($deskUser?->isAdmin())
                    <a class="nav-link {{ request()->routeIs('rentals.staff.*') ? 'active' : '' }}" href="{{ route('rentals.staff.index') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        Staff
                    </a>
                @endif
            @elseif(!isset($activeProject) || !$activeProject)
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                    Dashboard
                </a>
                <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>
                    Projects
                </a>
                @if($deskUser?->isAdmin())
                    <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
                        Activity Logs
                    </a>
                @endif
            @else
                {{-- Contextual Active Project Navigation (Dashboard, Projects, Activity are hidden) --}}
                <div id="active-project-pill" style="display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:9999px; font-size:0.75rem; font-weight:600; background:rgba(47,109,79,0.35); color:#a7f3d0; border:1px solid rgba(47,109,79,0.6); margin-right:4px;">
                    <span style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $activeProject->name }} ({{ $activeProject->code }})">📁 {{ $activeProject->name }}</span>
                    <a href="{{ route('projects.clear-active') }}" style="display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; border-radius:50%; background:rgba(255,255,255,0.15); color:#fff; font-size:11px; line-height:1; transition:background 120ms;" title="Exit Project Context">✕</a>
                </div>

                <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
                    Orders
                </a>
                <a class="nav-link {{ request()->routeIs('manifest.*') ? 'active' : '' }}" href="{{ route('manifest.index') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                    Manifest
                </a>
                @if(auth()->user()?->isAdmin())
                    <a class="nav-link {{ request()->routeIs('fulfillment.*') ? 'active' : '' }}" href="{{ route('fulfillment.show', $activeProject) }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Fulfillment
                    </a>
                @endif
            @endif
            @if($deskUser && !$deskUser->isFieldStaff() && !$isRentalDesk)
            <button type="button" class="nav-link" id="nav-export-report-btn" onclick="openExportModal()" style="background:transparent; border-top:none; border-left:none; border-right:none; cursor:pointer; font-family:inherit;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Export Report
            </button>
            @endif
        </nav>

        <div class="topnav-user">
            {{-- ── Profile Dropdown ──────────────────── --}}
            <div class="profile-menu" id="profile-menu">
                <button class="profile-trigger" id="profile-trigger" type="button" aria-haspopup="true" aria-expanded="false">
                    <span class="profile-avatar">
                        @if(auth()->user()->profile_image)
                            <img src="{{ asset('storage/' . auth()->user()->profile_image) }}" alt="{{ auth()->user()->name }}">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </span>
                    <span>{{ auth()->user()->name }}</span>
                    <svg class="profile-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </button>

                <div class="profile-dropdown" id="profile-dropdown" role="menu">
                    {{-- User info header --}}
                    <div class="profile-dropdown-header">
                        <div class="profile-dropdown-name">{{ auth()->user()->name }}</div>
                        <div class="profile-dropdown-email">{{ auth()->user()->email }}</div>
                        <span class="profile-dropdown-role">{{ auth()->user()->isAdmin() ? 'Admin' : (auth()->user()->isFieldStaff() ? 'Field Staff' : 'Back Office') }}</span>
                    </div>

                    @if(auth()->user()?->isAdmin())
                        {{-- Account --}}
                        <div class="drop-section-label">Account</div>
                        <a class="drop-item" href="{{ route('profile.edit') }}" role="menuitem">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4.5 5-6.5 8-6.5s6.5 2 8 6.5"/></svg>
                            Edit Profile
                        </a>

                        {{-- Admin: Users section --}}
                        <div class="drop-divider"></div>
                        <div class="drop-section-label">Administration</div>
                        <a class="drop-item" href="{{ route('users.index') }}" role="menuitem">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Users
                        </a>
                        <a class="drop-item" href="{{ route('courier-settings.edit') }}" role="menuitem">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.1a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                            Courier Settings
                        </a>
                        <div class="drop-divider"></div>
                    @else
                        <div class="drop-divider"></div>
                    @endif

                    {{-- Logout --}}
                    <form action="{{ route('logout') }}" method="POST" style="margin:0;" data-confirm="Are you sure you want to log out?">
                        @csrf
                        <button class="drop-item drop-item-danger" type="submit" role="menuitem" style="width:100%;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <button class="nav-toggle" type="button" id="nav-toggle" aria-label="Toggle menu" aria-expanded="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
    </div>

    <nav class="mobile-nav" id="mobile-nav">
        @if($deskUser?->isFieldStaff())
            <a class="nav-link {{ request()->routeIs('rentals.my-visits') || request()->routeIs('rentals.visits.*') ? 'active' : '' }}" href="{{ route('rentals.my-visits') }}">My Visits</a>
        @elseif($isRentalDesk)
            <a class="nav-link {{ request()->routeIs('rentals.dashboard') ? 'active' : '' }}" href="{{ route('rentals.dashboard') }}">Dashboard</a>
            <a class="nav-link {{ request()->routeIs('rentals.sites.*') ? 'active' : '' }}" href="{{ route('rentals.sites.index') }}">Sites</a>
            <a class="nav-link {{ request()->routeIs('rentals.visits.*') || request()->routeIs('rentals.my-visits') ? 'active' : '' }}" href="{{ route('rentals.visits.index') }}">Visits</a>
            @if($deskUser?->isAdmin())
                <a class="nav-link {{ request()->routeIs('rentals.staff.*') ? 'active' : '' }}" href="{{ route('rentals.staff.index') }}">Staff</a>
            @endif
        @elseif(!isset($activeProject) || !$activeProject)
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">Projects</a>
            @if($deskUser?->isAdmin())
                <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">Activity Logs</a>
            @endif
        @else
            <div style="padding: 6px 12px; margin: 4px 0; background: rgba(47,109,79,0.22); border-radius: 6px; display:flex; align-items:center; justify-content:space-between; font-size:0.8rem; font-weight:600; color:#a7f3d0;">
                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">📁 {{ $activeProject->name }}</span>
                <a href="{{ route('projects.clear-active') }}" style="color:#fff; padding: 2px 6px; background:rgba(255,255,255,0.15); border-radius:4px; font-size:0.75rem;">Exit ✕</a>
            </div>
            <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">Orders</a>
            <a class="nav-link {{ request()->routeIs('manifest.*') ? 'active' : '' }}" href="{{ route('manifest.index') }}">Manifest</a>
            @if(auth()->user()?->isAdmin())
                <a class="nav-link {{ request()->routeIs('fulfillment.*') ? 'active' : '' }}" href="{{ route('fulfillment.show', $activeProject) }}">Fulfillment</a>
            @endif
        @endif
        @if($deskUser && !$deskUser->isFieldStaff() && !$isRentalDesk)
        <button type="button" class="nav-link" onclick="openExportModal()" style="background:transparent; border:none; cursor:pointer; width:100%; text-align:left;">Export Report</button>
        @endif

        @if(auth()->user()?->isAdmin())
            <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}">Edit Profile</a>
            <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Users</a>
            <a class="nav-link {{ request()->routeIs('courier-settings.*') ? 'active' : '' }}" href="{{ route('courier-settings.edit') }}">Courier Settings</a>
        @endif
        <form action="{{ route('logout') }}" method="POST" data-confirm="Are you sure you want to log out?">
            @csrf
            <button class="nav-link" type="submit" style="cursor:pointer; width:100%; text-align:left;">Logout</button>
        </form>
    </nav>
</header>

<main class="content">
    <div class="page">
        @if(View::hasSection('page_title') && trim(View::yieldContent('page_title')) !== '')
        <div class="topbar">
            <div>
                <h1 class="page-title">@yield('page_title')</h1>
                @hasSection('page_subtitle')
                    <p class="page-subtitle">@yield('page_subtitle')</p>
                @endif
            </div>
            <div class="toolbar">
                @yield('page_actions')
            </div>
        </div>
        @endif

        @yield('content')
    </div>
</main>

{{-- Toast Container --}}
<div id="toast-container"></div>

@include('partials.export-report-modal')

<script>
    (function () {
        window.showToast = function (message, type = 'success', duration = 5000) {
            let container = document.getElementById('toast-container');
            if (!container) {
                container = document.createElement('div');
                container.id = 'toast-container';
                document.body.appendChild(container);
            }

            const iconMap = {
                success: '✅',
                warning: '⚠️',
                danger: '❌',
                error: '❌',
                info: 'ℹ️'
            };

            const toast = document.createElement('div');
            toast.className = `toast-item toast-${type}`;

            const iconSpan = document.createElement('span');
            iconSpan.className = 'toast-icon';
            iconSpan.textContent = iconMap[type] || 'ℹ️';

            const bodyDiv = document.createElement('div');
            bodyDiv.className = 'toast-body';
            if (typeof message === 'string' && (message.includes('<') || message.includes('&'))) {
                bodyDiv.innerHTML = message;
            } else {
                bodyDiv.textContent = message;
            }

            const closeBtn = document.createElement('button');
            closeBtn.className = 'toast-close';
            closeBtn.innerHTML = '&times;';
            closeBtn.title = 'Close';
            closeBtn.onclick = function () {
                dismissToast(toast);
            };

            toast.appendChild(iconSpan);
            toast.appendChild(bodyDiv);
            toast.appendChild(closeBtn);
            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.add('toast-show');
            });

            if (duration > 0) {
                setTimeout(() => {
                    dismissToast(toast);
                }, duration);
            }
        };

        function dismissToast(toast) {
            if (toast.classList.contains('toast-hide')) return;
            toast.classList.remove('toast-show');
            toast.classList.add('toast-hide');
            setTimeout(() => {
                toast.remove();
            }, 300);
        }

        window.copyAwbToClipboard = function (awb) {
            if (!awb || awb === '—') return;
            const cleanAwb = String(awb).trim();
            if (!cleanAwb) return;

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(cleanAwb).catch(() => {
                    fallbackCopy(cleanAwb);
                });
            } else {
                fallbackCopy(cleanAwb);
            }

            function fallbackCopy(text) {
                try {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.left = '-9999px';
                    textarea.style.top = '-9999px';
                    textarea.style.opacity = '0';
                    textarea.setAttribute('readonly', '');
                    document.body.appendChild(textarea);
                    textarea.select();
                    textarea.setSelectionRange(0, 99999);
                    document.execCommand('copy');
                    document.body.removeChild(textarea);
                } catch (e) {
                    // silently ignore
                }
            }
        };
    })();
</script>

@php
    $statusKey = session('status');
    $statusMsg = null;
    $statusType = 'success';

    if ($statusKey) {
        $skipped = session('bulk_skipped', 0);
        $count   = session('bulk_count', 0);

        $statusMsg = match($statusKey) {
            'order-created'          => 'Order created successfully.',
            'order-updated'          => 'Order updated successfully.',
            'orders-updated'         => 'Orders updated successfully.',
            'orders-imported'        => 'Orders imported successfully.',
            'orders-deleted'         => 'Order deleted successfully.',
            'order-status-updated'   => 'Order status updated successfully.',
            'shipment-updated'       => 'Shipment status updated successfully.',
            'manifest-pending-updated' => 'Order marked as manifest pending.',
            'bulk-orders-deleted'    => "{$count} order(s) deleted.",
            'bulk-labels-generated'  => "Labels generated for {$count} order(s)." . ($skipped ? " ({$skipped} skipped)" : ''),
            'bulk-shipment-created'  => "Shipment created for {$count} order(s)." . ($skipped ? " ({$skipped} skipped)" : ''),
            'bulk-labels-downloaded' => "Labels ready for {$count} order(s).",
            'bulk-labels-printed'    => "Labels sent to print queue for {$count} order(s).",
            'project-created'        => 'Project created successfully.',
            'project-updated'        => 'Project updated successfully.',
            'project-deleted'        => 'Project deleted successfully.',
            'projects-bulk-deleted'  => "Selected projects deleted successfully.",
            'user-created'           => 'User created successfully.',
            'user-updated'           => 'User updated successfully.',
            'user-deleted'           => 'User deleted successfully.',
            'cannot-delete-self'     => 'You cannot delete your own account.',
            'warehouse-created'      => 'Warehouse created successfully.',
            'partner-updated'        => 'Courier partner settings saved successfully.',
            'api-added'              => 'Custom API added successfully.',
            'api-deleted'            => 'Custom API deleted successfully.',
            'manifest-finalized'     => 'Manifest finalized successfully.',
            'manifests-finalized'    => 'Manifests finalized successfully.',
            'booking-cancelled'      => 'Shipment booking cancelled successfully.',
            default                  => is_string($statusKey) ? ucwords(str_replace(['-', '_'], ' ', $statusKey)) : null,
        };

        if ($statusKey === 'cannot-delete-self' || str_contains($statusKey, 'delete')) {
            $statusType = 'warning';
        }
    }

    if (session('error')) {
        $statusMsg = session('error');
        $statusType = 'danger';
    } elseif (session('success')) {
        $statusMsg = session('success');
        $statusType = 'success';
    } elseif (session('warning')) {
        $statusMsg = session('warning');
        $statusType = 'warning';
    }
@endphp

@if ($statusMsg)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        showToast(@json($statusMsg), '{{ $statusType }}', 5000);
    });
</script>
@endif

@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', function () {
        @foreach ($errors->all() as $err)
            showToast(@json($err), 'danger', 6000);
        @endforeach
    });
</script>
@endif

<script>
    // Mobile nav toggle
    document.getElementById('nav-toggle')?.addEventListener('click', function () {
        const nav = document.getElementById('mobile-nav');
        const isOpen = nav.classList.toggle('is-open');
        this.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    // Profile dropdown: click toggle + click-outside close
    (function () {
        const menu    = document.getElementById('profile-menu');
        const trigger = document.getElementById('profile-trigger');
        const dropdown = document.getElementById('profile-dropdown');
        if (!menu || !trigger) return;

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const open = menu.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!menu.contains(e.target)) {
                menu.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

    })();
</script>

{{-- Custom confirmation modal --}}
<div id="custom-confirm-modal" style="
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 200ms ease;
">
    <div class="confirm-card" style="
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 20px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
        width: 100%;
        max-width: 420px;
        padding: 24px;
        transform: scale(0.95);
        transition: transform 200ms cubic-bezier(0.34, 1.56, 0.64, 1);
        text-align: center;
    ">
        <div style="
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--color-brand-soft);
            color: var(--color-brand-strong);
            margin-bottom: 16px;
        " id="confirm-icon-wrapper">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        </div>
        <h3 style="
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--color-text);
        " id="confirm-title">Confirm Action</h3>
        <p style="
            font-size: 0.9rem;
            line-height: 1.5;
            color: var(--color-muted);
            margin-bottom: 20px;
        " id="confirm-message">Are you sure you want to proceed?</p>

        {{-- Optional Input Container (e.g. Cancellation Reason) --}}
        <div id="confirm-input-container" style="display:none; margin-bottom: 20px; text-align: left;">
            <label id="confirm-input-label" style="display:block; font-size:0.85rem; font-weight:600; color:var(--color-muted); margin-bottom:6px;">Cancellation Reason</label>
            <textarea id="confirm-input-field" rows="2" placeholder="Enter reason for cancellation..." style="width:100%; border:1px solid var(--color-border); border-radius:8px; padding:10px 12px; font-size:0.88rem; background:var(--color-surface); color:var(--color-text); font-family:inherit; resize:vertical; box-sizing:border-box; outline:none; transition:border-color 140ms;"></textarea>
            <div id="confirm-input-error" style="display:none; color:var(--color-danger); font-size:0.78rem; margin-top:4px; font-weight:500;">Please enter a cancellation reason.</div>
        </div>

        <div style="
            display: flex;
            gap: 12px;
            justify-content: center;
        ">
            <button type="button" class="btn" id="confirm-cancel-btn" style="flex: 1; padding: 10px 16px; font-weight: 600;">Cancel</button>
            <button type="button" class="btn btn-primary" id="confirm-submit-btn" style="flex: 1; padding: 10px 16px; font-weight: 600;">Confirm</button>
        </div>
    </div>
</div>

<script>
    (function() {
        const modal = document.getElementById('custom-confirm-modal');
        const card = modal.querySelector('.confirm-card');
        const titleEl = document.getElementById('confirm-title');
        const msgEl = document.getElementById('confirm-message');
        const cancelBtn = document.getElementById('confirm-cancel-btn');
        const submitBtn = document.getElementById('confirm-submit-btn');
        const iconWrapper = document.getElementById('confirm-icon-wrapper');
        const inputContainer = document.getElementById('confirm-input-container');
        const inputLabel = document.getElementById('confirm-input-label');
        const inputField = document.getElementById('confirm-input-field');
        const inputError = document.getElementById('confirm-input-error');

        let currentCallback = null;
        let currentOptions = null;

        let modalOpenedAt = 0;

        window.customConfirm = function(options, callback) {
            currentOptions = typeof options === 'string' ? { message: options } : (options || {});
            const title = currentOptions.title || 'Confirm Action';
            const message = currentOptions.message || '';
            const confirmText = currentOptions.confirmText || 'Confirm';
            const cancelText = currentOptions.cancelText || 'Cancel';
            const isDanger = currentOptions.isDanger || false;
            const isWarning = currentOptions.isWarning || false;
            const showInput = currentOptions.showInput || false;

            titleEl.textContent = title;
            msgEl.innerHTML = message;
            submitBtn.textContent = confirmText;
            cancelBtn.textContent = cancelText;
            currentCallback = callback || (currentOptions && (currentOptions.onConfirm || currentOptions.callback));

            if (showInput) {
                inputContainer.style.display = 'block';
                inputLabel.textContent = currentOptions.inputLabel || 'Cancellation Reason';
                inputField.placeholder = currentOptions.inputPlaceholder || 'Enter reason for cancellation...';
                inputField.value = currentOptions.inputValue || '';
                if (inputError) inputError.style.display = 'none';
                inputField.style.borderColor = 'var(--color-border)';
            } else {
                inputContainer.style.display = 'none';
                inputField.value = '';
            }

            if (currentOptions.alertOnly) {
                cancelBtn.style.display = 'none';
            } else {
                cancelBtn.style.display = '';
            }

            // Reset any inline overrides
            submitBtn.style.background = '';
            submitBtn.style.borderColor = '';
            submitBtn.style.color = '';

            if (isDanger) {
                submitBtn.className = 'btn btn-danger';
                iconWrapper.style.background = 'var(--color-danger-soft)';
                iconWrapper.style.color = 'var(--color-danger)';
                iconWrapper.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2M10 11v6M14 11v6"/></svg>';
            } else if (isWarning) {
                submitBtn.className = 'btn';
                submitBtn.style.background = '#d97706';
                submitBtn.style.borderColor = '#d97706';
                submitBtn.style.color = '#ffffff';
                iconWrapper.style.background = 'rgba(217, 119, 6, 0.12)';
                iconWrapper.style.color = '#d97706';
                iconWrapper.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>';
            } else {
                submitBtn.className = 'btn btn-primary';
                iconWrapper.style.background = 'var(--color-brand-soft)';
                iconWrapper.style.color = 'var(--color-brand-strong)';
                iconWrapper.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
            }

            modal.style.display = 'flex';
            modalOpenedAt = Date.now();
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                card.style.transform = 'scale(1)';
                if (showInput) {
                    inputField.focus();
                } else {
                    if (document.activeElement && typeof document.activeElement.blur === 'function') {
                        document.activeElement.blur();
                    }
                }
            });
        };

        window.customAlert = function(options, callback) {
            if (typeof options === 'string') {
                options = { message: options };
            }
            options.alertOnly = true;
            options.confirmText = options.confirmText || 'OK';
            window.customConfirm(options, callback);
        };

        function closeConfirm(confirmed) {
            if (Date.now() - modalOpenedAt < 400) return;

            if (confirmed && currentOptions && currentOptions.showInput && currentOptions.inputRequired) {
                const val = inputField.value.trim();
                if (!val) {
                    if (inputError) inputError.style.display = 'block';
                    inputField.style.borderColor = 'var(--color-danger)';
                    inputField.focus();
                    return;
                }
            }

            const isAlert = Boolean(currentOptions && currentOptions.alertOnly);
            const callbackToRun = currentCallback;
            const optionsToUse = currentOptions;
            const inputVal = inputField.value.trim();

            modal.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                modal.style.display = 'none';
                if (typeof callbackToRun === 'function') {
                    if (optionsToUse && optionsToUse.showInput) {
                        if (confirmed) {
                            callbackToRun(inputVal);
                        } else if (typeof optionsToUse.onCancel === 'function') {
                            optionsToUse.onCancel();
                        }
                    } else if (isAlert || confirmed) {
                        callbackToRun(confirmed);
                    } else if (typeof optionsToUse?.onCancel === 'function') {
                        optionsToUse.onCancel();
                    }
                } else if (!confirmed && typeof optionsToUse?.onCancel === 'function') {
                    optionsToUse.onCancel();
                }
                currentCallback = null;
                currentOptions = null;
            }, 200);
        }

        cancelBtn.addEventListener('click', () => closeConfirm(false));
        submitBtn.addEventListener('click', () => closeConfirm(true));
        modal.addEventListener('click', (e) => {
            if (e.target === modal && !currentOptions?.alertOnly) closeConfirm(false);
        });
        document.addEventListener('keydown', (e) => {
            if (modal.style.display === 'flex') {
                if (e.key === 'Escape' && !currentOptions?.alertOnly) {
                    closeConfirm(false);
                }
            }
        });

        // Global forms submit interceptor
        document.addEventListener('submit', function (e) {
            const form = e.target;

            // If this form submission has already been confirmed, let it proceed
            if (form.dataset.confirmed === 'true') {
                return;
            }

            let confirmMsg = null;
            let isDanger = false;
            let title = 'Confirm Action';

            const methodInput = form.querySelector('input[name="_method"]');
            const method = methodInput ? methodInput.value.toUpperCase() : form.method.toUpperCase();

            if (form.hasAttribute('data-confirm')) {
                confirmMsg = form.getAttribute('data-confirm');
                if (form.querySelector('.btn-danger') || form.classList.contains('form-danger')) {
                    isDanger = true;
                    title = 'Confirm Delete';
                }
            } else if (method === 'DELETE') {
                confirmMsg = 'Are you sure you want to delete this? This action cannot be undone.';
                isDanger = true;
                title = 'Confirm Delete';
            } else if (form.action.endsWith('/logout')) {
                confirmMsg = 'Are you sure you want to log out?';
                title = 'Log Out';
            } else if (method === 'PUT' || method === 'PATCH') {
                // Avoid double prompt on inline status updates in order list
                if (form.id === 'status-update-form' || form.id === 'packaging-update-form') {
                    return;
                }
                confirmMsg = 'Are you sure you want to save these changes?';
                title = 'Save Changes';
            }

            if (confirmMsg) {
                e.preventDefault();
                window.customConfirm({
                    title: title,
                    message: confirmMsg,
                    isDanger: isDanger
                }, function() {
                    form.dataset.confirmed = 'true';
                    form.submit();
                });
            }
        });
    })();
</script>
@stack('scripts')
</body>
</html>
