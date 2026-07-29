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
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --color-ink: #101826;
            --color-canvas: #f1f3f6;
            --color-surface: #ffffff;
            --color-text: #101826;
            --color-muted: #5b6b7c;
            --color-brand: #2f6d4f;
            --color-brand-strong: #234f3a;
            --color-brand-soft: #e6f0ea;
            --color-border: #e1e5ea;
            --color-danger: #b3261e;
            --color-danger-soft: #fbeae8;
            --radius-app: 16px;
        }
        :root {
            --border: #e1e5ea;
            --text: #101826;
            --muted: #5b6b7c;
            --brand: #2f6d4f;
            --surface: #ffffff;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif;
            color: var(--color-text);
            background: var(--color-canvas);
        }
        a { color: inherit; text-decoration: none; }

        @layer components {
            .guest-shell {
                @apply grid;
                min-height: 100vh;
                grid-template-columns: 1.1fr 0.9fr;
            }
            .guest-hero {
                @apply flex items-center justify-center p-10;
                background: var(--color-ink);
                color: #fff;
            }
            .guest-panel { @apply flex items-center justify-center p-8; }
            .hero-card { @apply w-full p-8; max-width: 560px; }
            .brand { @apply inline-flex items-center gap-2.5 font-semibold mb-6; }
            .brand-mark {
                @apply flex items-center justify-center w-10 h-10 rounded-xl;
                background: var(--color-brand);
            }
            .hero-title {
                font-size: clamp(2rem, 3.4vw, 3.1rem);
                line-height: 1.08;
                margin: 0 0 16px;
                letter-spacing: -0.02em;
                font-weight: 600;
            }
            .hero-copy { color: rgba(255,255,255,0.68); max-width: 52ch; font-size: 1rem; line-height: 1.65; }
            .hero-points { @apply grid gap-3 mt-7; }
            .point {
                @apply flex gap-3 rounded-xl;
                padding: 14px 16px;
                background: rgba(255,255,255,0.06);
                border: 1px solid rgba(255,255,255,0.1);
            }
            .point strong { @apply block mb-1; font-weight: 600; }
            .point span { color: rgba(255,255,255,0.6); font-size: .9rem; }
            .panel-card {
                @apply border p-7.5;
                width: min(100%, 460px);
                background: var(--color-surface);
                border-color: var(--color-border);
                border-radius: var(--radius-app);
            }
            .page-title { @apply m-0 font-semibold; font-size: 1.5rem; letter-spacing: -0.01em; }
            .page-subtitle { color: var(--color-muted); margin: 6px 0 0; font-size: .92rem; }
            .form-grid { @apply grid gap-3.5 mt-5.5; }
            .grid-2 { @apply grid gap-3.5; grid-template-columns: repeat(2, minmax(0, 1fr)); }
            label { @apply grid gap-1.5 font-medium; font-size: .9rem; }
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
            .btn {
                @apply inline-flex items-center justify-center gap-2 border font-medium cursor-pointer text-sm;
                padding: 10px 16px;
                border-radius: 10px;
                background: var(--color-surface);
                border-color: var(--color-border);
                color: var(--color-text);
                transition: background-color 140ms ease;
            }
            .btn:hover { background: var(--color-canvas); }
            .btn-primary { background: var(--color-brand); border-color: var(--color-brand); @apply text-white; }
            .btn-primary:hover { background: var(--color-brand-strong); border-color: var(--color-brand-strong); }
            .toolbar { @apply flex gap-2.5 flex-wrap mt-1.5; }
            .muted { color: var(--color-muted); }
            .flash {
                @apply mt-4.5 text-sm;
                padding: 12px 14px;
                border-radius: 10px;
                background: #eff6ff;
                color: #1d4ed8;
                border: 1px solid #bfdbfe;
            }
            .error-list {
                padding: 12px 14px;
                border-radius: 10px;
                background: var(--color-danger-soft);
                border: 1px solid rgba(179, 38, 30, 0.2);
                color: var(--color-danger);
                font-size: .9rem;
            }
            .input-error { color: var(--color-danger); font-size: .82rem; }
            .field-invalid { border-color: var(--color-danger) !important; background: var(--color-danger-soft); }
        }

        @media (max-width: 980px) {
            .guest-shell { grid-template-columns: 1fr; }
            .guest-hero { padding-bottom: 0; }
        }
        @media (max-width: 640px) {
            .guest-hero, .guest-panel { padding: 18px; }
            .panel-card, .hero-card { padding: 22px; }
            .grid-2 { grid-template-columns: 1fr; }
            .toolbar .btn { width: 100%; }
        }
    </style>
    @stack('head')
</head>
<body>
<div class="guest-shell">
    <section class="guest-hero">
        <div class="hero-card">
            <div class="brand">
                <span class="brand-mark">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5c-2.5-1.5-4.5-4-4.5-6.5 0-1.5 1-2.5 2.5-2.5 1.5 0 2 3.5 2 9z"/><path d="M12 20.5c2.5-1.5 4.5-4 4.5-6.5 0-1.5-1-2.5-2.5-2.5-1.5 0-2 3.5-2 9z"/></svg>
                </span>
                <div>{{ config('app.name') }}</div>
            </div>
            <h1 class="hero-title">Keep the order flow moving without losing track.</h1>
            <p class="hero-copy">
                Manage projects, create orders, update packaging, and prepare labels from one operations workspace.
            </p>
            <div class="hero-points">
                <div class="point"><div>01</div><div><strong>Project control</strong><span>Track client work, timelines, and status.</span></div></div>
                <div class="point"><div>02</div><div><strong>Order operations</strong><span>Import, edit, and ship orders with clarity.</span></div></div>
                <div class="point"><div>03</div><div><strong>Packaging flow</strong><span>Move orders through packing, labels, and invoices.</span></div></div>
            </div>
        </div>
    </section>
    <section class="guest-panel">
        <div>
            <div class="panel-card">
                <h2 class="page-title">@yield('page_title', config('app.name'))</h2>
                <p class="page-subtitle">@yield('page_subtitle', 'Access the workspace')</p>
                @if ($errors->any())
                    <div class="error-list" style="margin-top:18px;">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                @if (session('status'))
                    <div class="flash">{{ session('status') }}</div>
                @endif
                @yield('content')
            </div>
        </div>
    </section>
</div>
@stack('scripts')
</body>
</html>
