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
            html, body { margin: 0; padding: 0; }
            body {
                font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif;
                background: var(--color-canvas);
                color: var(--color-text);
            }
            a { color: inherit; text-decoration: none; }
            ::selection { background: var(--color-brand-soft); }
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
                height: 64px;
            }
            .brand { @apply inline-flex items-center gap-2.5 font-semibold text-white shrink-0; font-size: 1.02rem; }
            .brand-mark {
                @apply flex items-center justify-center w-8 h-8 rounded-lg shrink-0;
                background: var(--color-brand);
            }
            .topnav-links { @apply hidden md:flex items-center gap-1 flex-1; }
            .nav-link {
                @apply inline-flex items-center gap-2 px-3 h-16 text-sm font-medium border-b-2 border-transparent;
                color: rgba(255,255,255,0.68);
                transition: color 140ms ease, border-color 140ms ease;
            }
            .nav-link.active, .nav-link:hover { color: #fff; border-color: var(--color-brand); }
            .topnav-user { @apply hidden md:flex items-center gap-1; }
            .nav-toggle {
                @apply md:hidden ml-auto inline-flex items-center justify-center w-9 h-9 rounded-lg;
                color: #fff;
                background: rgba(255,255,255,0.08);
            }
            .mobile-nav {
                @apply md:hidden hidden flex-col gap-0.5 px-4 pb-4;
                background: var(--color-ink);
                border-top: 1px solid rgba(255,255,255,0.08);
            }
            .mobile-nav.is-open { @apply flex; }
            .mobile-nav .nav-link { @apply h-11 border-b-0 border-l-2 pl-3 rounded-md; }
            .mobile-nav .nav-link.active, .mobile-nav .nav-link:hover { background: rgba(255,255,255,0.06); }

            .content { @apply px-6 py-7; }
            .page { max-width: 1500px; @apply mx-auto; }
            .topbar { @apply flex items-start justify-between gap-4 mb-6 flex-wrap pb-5 border-b; border-color: var(--color-border); }
            .page-title { @apply m-0 font-semibold; font-size: 1.5rem; letter-spacing: -0.01em; }
            .page-subtitle { @apply mt-1.5 mb-0 text-sm; color: var(--color-muted); }
            .toolbar { @apply flex gap-2.5 flex-wrap; }

            .btn {
                @apply inline-flex items-center gap-2 border px-3.5 py-2.5 rounded-lg font-medium text-sm cursor-pointer;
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
                @apply border rounded-2xl;
                background: var(--color-surface);
                border-color: var(--color-border);
            }
            .card-pad { @apply p-4.5; }
            .grid { @apply grid gap-4.5; }
            .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .metric { @apply grid gap-2; }
            .metric-label { color: var(--color-muted); font-size: 0.85rem; font-weight: 500; }
            .metric-value { @apply font-semibold; font-size: 1.65rem; font-family: "IBM Plex Mono", monospace; }
            .metric-note { color: var(--color-muted); font-size: 0.82rem; }
            .section-head { @apply flex items-center justify-between gap-3; margin: 28px 0 14px; }
            .section-head h2 { @apply m-0 font-semibold; font-size: 1rem; }
            .section-head p { @apply m-0; color: var(--color-muted); font-size: .88rem; }
            .table-wrap { @apply overflow-x-auto; }
            table { @apply w-full border-collapse; min-width: 720px; }
            th, td {
                @apply px-4 py-3.5 text-left align-top border-b;
                border-color: var(--color-border);
            }
            th { color: var(--color-muted); font-size: 0.76rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
            .badge {
                @apply inline-flex items-center px-2.5 py-1 rounded-full font-medium;
                font-size: 0.78rem;
                background: var(--color-surface-alt);
                color: var(--color-muted);
            }
            .badge-success { background: var(--color-brand-soft); color: var(--color-brand-strong); }
            .badge-warning { background: var(--color-warning-soft); color: var(--color-warning); }
            .badge-info { background: var(--color-info-soft); color: var(--color-info); }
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
<header class="topnav">
    <div class="topnav-inner">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5c-2.5-1.5-4.5-4-4.5-6.5 0-1.5 1-2.5 2.5-2.5 1.5 0 2 3.5 2 9z"/><path d="M12 20.5c2.5-1.5 4.5-4 4.5-6.5 0-1.5-1-2.5-2.5-2.5-1.5 0-2 3.5-2 9z"/></svg>
            </span>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="topnav-links">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>
                Projects
            </a>
            <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5V8Z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/></svg>
                Orders
            </a>
            <a class="nav-link {{ request()->routeIs('shipments.*') ? 'active' : '' }}" href="{{ route('shipments.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2" ry="2"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                Shipment
            </a>
            <a class="nav-link {{ request()->routeIs('manifest.*') ? 'active' : '' }}" href="{{ route('manifest.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
                Manifest
            </a>
            <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
                Activity Logs
            </a>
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
                        <span class="profile-dropdown-role">{{ ucfirst(auth()->user()->role) }}</span>
                    </div>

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
                        All Users
                    </a>
                    <a class="drop-item" href="{{ route('users.create') }}" role="menuitem">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        Create User
                    </a>
                    <a class="drop-item" href="{{ route('courier-settings.edit') }}" role="menuitem">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.1a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                        Courier Settings
                    </a>

                    {{-- Logout --}}
                    <div class="drop-divider"></div>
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
        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
        <a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}">Projects</a>
        <a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">Orders</a>
        <a class="nav-link {{ request()->routeIs('shipments.*') ? 'active' : '' }}" href="{{ route('shipments.index') }}">Shipment</a>
        <a class="nav-link {{ request()->routeIs('manifest.*') ? 'active' : '' }}" href="{{ route('manifest.index') }}">Manifest</a>
        <a class="nav-link {{ request()->routeIs('activity-logs.*') ? 'active' : '' }}" href="{{ route('activity-logs.index') }}">Activity Logs</a>
        <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}">Edit Profile</a>
        <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">All Users</a>
        <a class="nav-link" href="{{ route('users.create') }}">Create User</a>
        <a class="nav-link {{ request()->routeIs('courier-settings.*') ? 'active' : '' }}" href="{{ route('courier-settings.edit') }}">Courier Settings</a>
        <form action="{{ route('logout') }}" method="POST" data-confirm="Are you sure you want to log out?">
            @csrf
            <button class="nav-link" type="submit" style="cursor:pointer; width:100%; text-align:left;">Logout</button>
        </form>
    </nav>
</header>

<main class="content">
    <div class="page">
        <div class="topbar">
            <div>
                <h1 class="page-title">@yield('page_title', config('app.name'))</h1>
                <p class="page-subtitle">@yield('page_subtitle', 'Production order operations and automation')</p>
            </div>
            <div class="toolbar">
                @yield('page_actions')
            </div>
        </div>

        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif

        @yield('content')
    </div>
</main>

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
            margin-bottom: 24px;
        " id="confirm-message">Are you sure you want to proceed?</p>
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

        let currentCallback = null;

        window.customConfirm = function(options, callback) {
            const title = options.title || 'Confirm Action';
            const message = typeof options === 'string' ? options : options.message;
            const confirmText = options.confirmText || 'Confirm';
            const cancelText = options.cancelText || 'Cancel';
            const isDanger = options.isDanger || false;

            titleEl.textContent = title;
            msgEl.textContent = message;
            submitBtn.textContent = confirmText;
            cancelBtn.textContent = cancelText;
            currentCallback = callback;

            if (options.alertOnly) {
                cancelBtn.style.display = 'none';
            } else {
                cancelBtn.style.display = '';
            }

            if (isDanger) {
                submitBtn.className = 'btn btn-danger';
                iconWrapper.style.background = 'var(--color-danger-soft)';
                iconWrapper.style.color = 'var(--color-danger)';
                iconWrapper.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2M10 11v6M14 11v6"/></svg>';
            } else {
                submitBtn.className = 'btn btn-primary';
                iconWrapper.style.background = 'var(--color-brand-soft)';
                iconWrapper.style.color = 'var(--color-brand-strong)';
                iconWrapper.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
            }

            modal.style.display = 'flex';
            requestAnimationFrame(() => {
                modal.style.opacity = '1';
                card.style.transform = 'scale(1)';
            });
        };

        function closeConfirm(confirmed) {
            modal.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                modal.style.display = 'none';
                if (confirmed && typeof currentCallback === 'function') {
                    currentCallback();
                }
                currentCallback = null;
            }, 200);
        }

        cancelBtn.addEventListener('click', () => closeConfirm(false));
        submitBtn.addEventListener('click', () => closeConfirm(true));
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeConfirm(false);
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

        // Auto-submit search/filter GET forms on input or select change
        (function () {
            const forms = document.querySelectorAll('form[method="GET"]');
            forms.forEach(form => {
                let debounceTimer;
                const debounceSubmit = () => {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        form.submit();
                    }, 500);
                };

                // Listen to typing on text/search inputs
                form.querySelectorAll('input[type="text"], input[type="search"]').forEach(input => {
                    input.addEventListener('input', debounceSubmit);
                });

                // Listen to changes on select elements
                form.querySelectorAll('select').forEach(select => {
                    select.addEventListener('change', () => {
                        form.submit();
                    });
                });
            });
        })();
    })();
</script>
@stack('scripts')
</body>
</html>