<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Portal Login | Plantsguru</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #2f6d4f;
            --brand-dark: #234f3a;
            --surface: #ffffff;
            --canvas: #0d1527;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --danger: #dc2626;
            --danger-soft: #fee2e2;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--canvas);
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            -webkit-font-smoothing: antialiased;
        }

        .login-box {
            width: 100%;
            max-width: 380px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .brand-header {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            background: rgba(47, 109, 79, 0.25);
            border: 1.5px solid #2f6d4f;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4ade80;
        }

        .brand-name {
            font-size: 1.35rem;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.01em;
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 0.78rem;
            color: #94a3b8;
        }

        .login-card {
            background: var(--surface);
            border-radius: 12px;
            padding: 22px 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
            color: var(--text-main);
        }

        .error-alert {
            background: var(--danger-soft);
            border: 1px solid rgba(220, 38, 38, 0.25);
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 14px;
            color: var(--danger);
            font-size: 0.78rem;
            font-weight: 500;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: 14px;
        }

        .form-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-muted);
        }

        .form-input {
            width: 100%;
            height: 38px;
            padding: 0 12px;
            border-radius: 6px;
            border: 1.5px solid var(--border);
            background: #f8fafc;
            color: var(--text-main);
            font-size: 0.88rem;
            font-family: 'IBM Plex Mono', monospace;
            outline: none;
            transition: all 0.15s ease;
        }

        .form-input:focus {
            background: #ffffff;
            border-color: var(--brand);
            box-shadow: 0 0 0 3px rgba(47, 109, 79, 0.12);
        }

        .btn-submit {
            width: 100%;
            height: 38px;
            background: var(--brand);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background-color 0.15s ease;
        }

        .btn-submit:hover {
            background: var(--brand-dark);
        }

        .card-footer {
            margin-top: 14px;
            padding-top: 10px;
            border-top: 1px solid var(--border);
            text-align: center;
            font-size: 0.7rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>

    <div class="login-box">
        <div class="brand-header">
            <div class="brand-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
            </div>
            <div>
                <h1 class="brand-name">Plantsguru</h1>
                <p class="brand-sub">Client Tracking Portal</p>
            </div>
        </div>

        <div class="login-card">
            @if (session('status'))
                <div style="background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.3); border-radius: 6px; padding: 8px 12px; margin-bottom: 14px; color: #15803d; font-size: 0.78rem; font-weight: 500;">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="error-alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('portal.login.submit') }}">
                @csrf

                <div class="form-group">
                    <label for="client_id" class="form-label">Client Access ID</label>
                    <input
                        type="text"
                        name="client_id"
                        id="client_id"
                        value="{{ old('client_id') }}"
                        placeholder="e.g. PG-PRJ2026"
                        required
                        autofocus
                        class="form-input"
                    >
                </div>

                <button type="submit" class="btn-submit">
                    <span>View Project Progress</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                    </svg>
                </button>
            </form>

            <div class="card-footer">
                Access counted upon login • 30-minute secure session
            </div>
        </div>
    </div>

</body>
</html>
