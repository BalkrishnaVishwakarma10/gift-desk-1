<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Access Limit Reached | Plantsguru</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #2f6d4f;
            --surface: #ffffff;
            --canvas: #0d1527;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --info-bg: #eff6ff;
            --info-border: #bfdbfe;
            --info-text: #1d4ed8;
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

        .notice-box {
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

        .card {
            background: var(--surface);
            border-radius: 12px;
            padding: 22px 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.35);
            color: var(--text-main);
            text-align: center;
        }

        .icon-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--info-bg);
            border: 1.5px solid var(--info-border);
            color: var(--info-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
        }

        .card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 6px;
        }

        .card-desc {
            font-size: 0.8rem;
            color: var(--text-muted);
            line-height: 1.45;
            margin-bottom: 16px;
        }

        .meta-box {
            background: #f8fafc;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 0.76rem;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .meta-row strong {
            color: var(--text-main);
        }

        .footer-note {
            font-size: 0.72rem;
            color: var(--text-muted);
            line-height: 1.4;
        }
    </style>
</head>
<body>

    <div class="notice-box">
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

        <div class="card">
            <div class="icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>

            <h2 class="card-title">Daily Access Limit Reached</h2>
            <p class="card-desc">
                You have reached the maximum viewing limit of <strong>{{ $limit ?? 10 }} visits</strong> for today on project <strong>{{ $project->name ?? '' }}</strong>.
            </p>

            <div class="meta-box">
                <div class="meta-row">
                    <span>Daily Limit:</span>
                    <strong>{{ $limit ?? 10 }} views / day</strong>
                </div>
                <div class="meta-row">
                    <span>Resets at:</span>
                    <strong style="color: var(--brand);">Midnight (00:00 AM)</strong>
                </div>
            </div>

            <p class="footer-note">
                This limit helps maintain fast, real-time performance. Please revisit tomorrow or contact your Plantsguru representative if you need an urgent update.
            </p>
        </div>
    </div>

</body>
</html>
