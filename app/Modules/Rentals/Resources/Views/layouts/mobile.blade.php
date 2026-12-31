<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#101826">
    <title>@yield('title', 'My Visits') — Plantsguru Rentals</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #101826;
            --bg: #eef2f0;
            --surface: #ffffff;
            --border: #dfe5e1;
            --text: #101826;
            --muted: #5b6b7c;
            --brand: #2f6d4f;
            --brand-dark: #214e38;
            --brand-soft: #e6f0ea;
            --danger: #b3261e;
            --danger-soft: #fbeae8;
            --warn: #b45309;
            --warn-soft: #fef3c7;
            --info: #1d4ed8;
            --info-soft: #e7eefc;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html, body {
            margin: 0; padding: 0;
            width: 100%; overflow-x: hidden;
            background: var(--bg);
            font-family: "IBM Plex Sans", system-ui, -apple-system, sans-serif;
            color: var(--text);
            -webkit-text-size-adjust: 100%;
        }
        a { color: inherit; text-decoration: none; }

        .m-shell {
            width: 100%;
            min-height: 100dvh;
            margin: 0 auto;
            background: var(--bg);
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 600px) {
            html, body { background: #dfe5e1; }
            .m-shell {
                max-width: 520px;
                box-shadow: 0 0 36px rgba(16, 24, 38, 0.14);
            }
        }

        .m-header {
            position: sticky;
            top: 0;
            z-index: 40;
            background: var(--ink);
            color: #fff;
            padding: 12px 14px;
            padding-top: max(12px, env(safe-area-inset-top));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .m-header-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .m-icon-btn {
            width: 36px; height: 36px; border-radius: 10px;
            background: rgba(255,255,255,0.10); border: none; color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; flex-shrink: 0;
        }
        .m-icon-btn:active { background: rgba(255,255,255,0.22); }
        .m-brand-mark {
            width: 32px; height: 32px; border-radius: 9px;
            background: var(--brand); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .m-title { font-size: 15px; font-weight: 700; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .m-subtitle { font-size: 11px; color: rgba(255,255,255,0.68); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .m-main {
            flex: 1;
            padding: 14px 14px 92px;
        }

        .m-flash {
            background: #e6f4ec;
            color: #166534;
            border: 1px solid #b7e1c7;
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .m-errors {
            background: var(--danger-soft);
            color: var(--danger);
            border: 1px solid #f4c7c3;
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        .m-errors ul { margin: 4px 0 0; padding-left: 18px; }

        .m-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 14px;
            box-shadow: 0 1px 3px rgba(16, 24, 38, 0.04);
        }

        .m-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            min-height: 44px; padding: 0 14px; border-radius: 11px;
            border: 1px solid var(--border); background: var(--surface);
            color: var(--text); font-size: 14px; font-weight: 600; cursor: pointer;
            font-family: inherit;
        }
        .m-btn:active { transform: scale(0.98); }
        .m-btn-primary {
            background: var(--brand); border-color: var(--brand); color: #fff;
        }
        .m-btn-primary:active { background: var(--brand-dark); }
        .m-btn-danger {
            background: var(--danger-soft); border-color: #f4c7c3; color: var(--danger);
        }

        .m-badge {
            display: inline-flex; align-items: center; padding: 3px 9px;
            border-radius: 999px; font-size: 11px; font-weight: 700;
        }
        .m-badge-green { background: var(--brand-soft); color: var(--brand-dark); }
        .m-badge-blue { background: var(--info-soft); color: var(--info); }
        .m-badge-red { background: var(--danger-soft); color: var(--danger); }
        .m-badge-amber { background: var(--warn-soft); color: var(--warn); }

        .m-bottom-bar {
            position: fixed;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 100%;
            max-width: 520px;
            background: rgba(255,255,255,0.97);
            backdrop-filter: blur(8px);
            border-top: 1px solid var(--border);
            padding: 8px 12px;
            padding-bottom: max(10px, env(safe-area-inset-bottom));
            z-index: 45;
        }

        .m-input {
            width: 100%; min-height: 44px; padding: 10px 12px;
            border-radius: 10px; border: 1px solid var(--border);
            background: #fff; color: var(--text); font-size: 16px; font-family: inherit;
        }
        textarea.m-input { min-height: 82px; resize: vertical; }

        /* Compatibility utilities for shared detail views (e.g. visits/show) */
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; }
        .card-pad { padding: 14px; }
        .muted { color: var(--muted); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            min-height: 36px; padding: 0 12px; border-radius: 9px;
            border: 1px solid var(--border); background: #fff; color: var(--text);
            font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit;
        }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-danger { background: var(--danger-soft); border-color: #f4c7c3; color: var(--danger); }
        .badge {
            display: inline-flex; align-items: center; padding: 2px 8px;
            border-radius: 999px; font-size: 11px; font-weight: 700;
            background: #f1f5f9; color: #334155;
        }

        @media (max-width: 480px) {
            html, body { background: var(--bg); }
            .m-shell { box-shadow: none; }
        }
    </style>
    @stack('head')
</head>
<body>
<div class="m-shell">
    <header class="m-header">
        <div class="m-header-left">
            @hasSection('back_url')
                <a href="@yield('back_url')" class="m-icon-btn" aria-label="Back">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                </a>
            @else
                <span class="m-brand-mark">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22V12"/><path d="M12 12C12 7 7 5 3 6c0 4 3 7 9 6Z"/><path d="M12 12c0-5 5-7 9-6 0 4-3 7-9 6Z"/></svg>
                </span>
            @endif
            <div style="min-width:0;">
                <div class="m-title">@yield('header_title', 'My Visits')</div>
                <div class="m-subtitle">@yield('header_subtitle', auth()->user()?->name ?? 'Plantsguru Rentals')</div>
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:6px; flex-shrink:0;">
            @if(auth()->user()?->canManageOffice())
                <a href="{{ route('rentals.dashboard') }}" class="m-icon-btn" title="Back to Desktop Rental Desk" style="width:auto; padding:0 10px; font-size:11px; font-weight:700; gap:4px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    Desktop
                </a>
            @endif
            <button type="button" class="m-icon-btn" title="Logout" aria-label="Logout" onclick="openLogoutModal()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </button>
        </div>
    </header>

    <main class="m-main">
        @if (session('status'))
            <div class="m-flash">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="m-errors">
                <strong>Please fix the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @hasSection('bottom_bar')
        <div class="m-bottom-bar">
            @yield('bottom_bar')
        </div>
    @endif
</div>

{{-- Logout Confirmation Modal --}}
<div id="m-logout-modal" onclick="if (event.target === this) closeLogoutModal();"
     style="display:none; position:fixed; inset:0; z-index:100; background:rgba(16,24,38,0.55); backdrop-filter:blur(2px); align-items:center; justify-content:center; padding:20px;">
    <div style="width:100%; max-width:340px; background:#fff; border-radius:16px; padding:20px; box-shadow:0 20px 50px rgba(16,24,38,0.28); text-align:center;">
        <div style="width:44px; height:44px; border-radius:999px; background:#fbeae8; color:#b3261e; display:inline-flex; align-items:center; justify-content:center; margin-bottom:10px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </div>
        <h3 style="margin:0 0 6px; font-size:17px; font-weight:700; color:#101826;">Log out?</h3>
        <p style="margin:0 0 18px; font-size:13.5px; color:#5b6b7c; line-height:1.4;">Are you sure you want to log out of your account?</p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <button type="button" onclick="closeLogoutModal()" class="m-btn" style="min-height:44px;">Cancel</button>
            <form action="{{ route('logout') }}" method="POST" style="margin:0;">
                @csrf
                <button type="submit" class="m-btn" style="width:100%; min-height:44px; background:#b3261e; border-color:#b3261e; color:#fff;">Logout</button>
            </form>
        </div>
    </div>
</div>

<script>
    function openLogoutModal() {
        document.getElementById('m-logout-modal').style.display = 'flex';
    }
    function closeLogoutModal() {
        document.getElementById('m-logout-modal').style.display = 'none';
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeLogoutModal();
    });
</script>
@stack('scripts')
</body>
</html>
