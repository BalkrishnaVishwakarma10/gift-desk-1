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
        html {
            font-size: 13.5px;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: "IBM Plex Sans", "Segoe UI", system-ui, sans-serif;
            color: var(--color-text);
            background: var(--color-canvas);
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

        @layer components {
            .guest-shell {
                @apply flex items-center justify-center p-6;
                min-height: 100vh;
                background: #0d1527;
            }
            .guest-container {
                @apply flex flex-col items-center w-full;
                max-width: 410px;
            }
            .brand-header {
                @apply flex flex-col items-center text-center mb-4;
            }
            .brand-mark-large {
                @apply flex items-center justify-center w-14 h-14 rounded-2xl mb-3;
                background: linear-gradient(135deg, var(--color-brand), #3b8761);
                box-shadow: 0 8px 16px rgba(47, 109, 79, 0.2);
            }
            .brand-title {
                @apply text-white font-bold m-0;
                font-size: 1.85rem;
                letter-spacing: -0.02em;
            }
            .brand-subtitle {
                color: rgba(255, 255, 255, 0.5);
                margin: 4px 0 0;
                font-size: 0.9rem;
                font-weight: 500;
            }
            
            .hero-context {
                @apply text-center mb-5;
            }
            .hero-title-centered {
                color: #ffffff;
                font-weight: 600;
                font-size: 1.25rem;
                line-height: 1.35;
                margin: 0 0 6px;
            }
            .hero-copy-centered {
                color: rgba(255, 255, 255, 0.4);
                font-size: 0.85rem;
                line-height: 1.4;
                margin: 0;
            }

            .panel-card {
                @apply w-full border p-6.5;
                background: var(--color-surface);
                border-color: rgba(255, 255, 255, 0.08);
                border-radius: 18px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.3);
            }
            .page-title { @apply m-0 font-semibold; font-size: 1.4rem; letter-spacing: -0.01em; }
            .page-subtitle { color: var(--color-muted); margin: 6px 0 0; font-size: .88rem; }
            .form-grid { @apply grid gap-3.5 mt-2; }
            .grid-2 { @apply grid gap-3; grid-template-columns: repeat(2, minmax(0, 1fr)); }
            label { @apply grid gap-1.5 font-semibold; font-size: .85rem; color: #374151; text-align: left; }
            
            input, select, textarea {
                @apply w-full rounded-xl border px-3.5 py-2.5;
                border-color: #cbd5e1;
                background: #f8fafc;
                color: var(--color-text);
                font: inherit;
                transition: all 150ms ease;
            }
            input:focus, select:focus, textarea:focus {
                outline: none;
                background: #ffffff;
                border-color: var(--color-brand);
                box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
            }
            
            .btn {
                @apply inline-flex items-center justify-center gap-2 border font-medium cursor-pointer text-sm;
                padding: 8px 14px;
                border-radius: 10px;
                background: var(--color-surface);
                border-color: var(--color-border);
                color: var(--color-text);
                transition: background-color 140ms ease;
            }
            .btn:hover { background: var(--color-canvas); }
            
            .toolbar {
                @apply flex flex-col items-center gap-3.5 mt-3;
                width: 100%;
            }
            .toolbar .btn-primary {
                @apply w-full flex items-center justify-center;
                background: var(--color-brand);
                border-color: var(--color-brand);
                color: #ffffff !important;
                padding: 10px 20px;
                border-radius: 12px;
                font-weight: 600;
                font-size: 0.92rem;
                box-shadow: 0 4px 10px rgba(47, 109, 79, 0.2);
                transition: all 150ms ease;
            }
            .toolbar .btn-primary:hover {
                background: var(--color-brand-strong);
                border-color: var(--color-brand-strong);
                box-shadow: 0 6px 14px rgba(47, 109, 79, 0.3);
            }
            .toolbar a.btn {
                @apply border-0 bg-transparent p-0 text-sm font-medium;
                color: var(--color-muted);
                transition: color 150ms ease;
            }
            .toolbar a.btn:hover {
                @apply bg-transparent;
                color: var(--color-brand);
                text-decoration: underline;
            }
            
            .muted { color: var(--color-muted); }
            .flash {
                padding: 12px 14px;
                border-radius: 10px;
                background: #eff6ff;
                color: #1d4ed8;
                border: 1px solid #bfdbfe;
                font-size: .9rem;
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

        @media (max-width: 640px) {
            .guest-shell { padding: 16px; }
            .panel-card { padding: 24px; }
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
    @stack('head')
</head>
<body>
<div class="guest-shell">
    <div class="guest-container">
        <!-- Logo and brand header -->
        <div class="brand-header">
            <span class="brand-mark-large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5c-2.5-1.5-4.5-4-4.5-6.5 0-1.5 1-2.5 2.5-2.5 1.5 0 2 3.5 2 9z"/><path d="M12 20.5c2.5-1.5 4.5-4 4.5-6.5 0-1.5-1-2.5-2.5-2.5-1.5 0-2 3.5-2 9z"/></svg>
            </span>
            <h1 class="brand-title">{{ config('app.name') }}</h1>
        </div>

        <!-- Optional Hero Context -->
        <div class="hero-context">
            <h2 class="hero-copy-centered">Keep the order flow moving without losing track.</h2>
        </div>

        <!-- Panel card containing login form -->
        <div class="panel-card">
            @if(trim($__env->yieldContent('page_title')) && trim($__env->yieldContent('page_title')) !== 'Login')
                <h2 class="page-title" style="margin-bottom: 16px;">@yield('page_title')</h2>
            @endif
            @if ($errors->any())
                <div class="error-list" style="margin-bottom: 18px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @if (session('status'))
                <div class="flash" style="margin-bottom: 18px;">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
