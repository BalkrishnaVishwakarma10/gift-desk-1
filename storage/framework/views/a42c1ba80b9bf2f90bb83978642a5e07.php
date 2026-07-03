<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e(config('app.name')); ?></title>
    <style>
        :root {
            --bg: #eef3f8;
            --bg-accent: #dff3ea;
            --surface: #ffffff;
            --surface-alt: #f7fafc;
            --text: #102133;
            --muted: #607089;
            --brand: #1f6feb;
            --brand-strong: #1655c2;
            --brand-soft: #dbeafe;
            --border: #d7e0ea;
            --danger: #c53030;
            --success: #1f7a4c;
            --shadow: 0 18px 45px rgba(16, 33, 51, 0.08);
            --radius: 16px;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: "Avenir Next", "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(31, 111, 235, 0.12), transparent 30%),
                radial-gradient(circle at right bottom, rgba(34, 197, 94, 0.09), transparent 24%),
                linear-gradient(180deg, #f7fafd 0%, #eef3f8 100%);
            color: var(--text);
        }
        a { color: inherit; text-decoration: none; }
        ::selection { background: var(--brand-soft); }
        .app-shell {
            display: grid;
            grid-template-columns: 270px 1fr;
            min-height: 100vh;
        }
        .sidebar {
            background: rgba(255,255,255,0.92);
            border-right: 1px solid var(--border);
            padding: 24px;
            backdrop-filter: blur(12px);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            margin-bottom: 28px;
        }
        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--brand), #49a6ff);
            box-shadow: var(--shadow);
        }
        .nav-group { display: grid; gap: 6px; }
        .nav-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-radius: 12px;
            color: var(--muted);
            transition: background-color 160ms ease, color 160ms ease, transform 160ms ease;
        }
        .nav-link.active, .nav-link:hover {
            background: var(--brand-soft);
            color: var(--text);
            transform: translateX(2px);
        }
        .content {
            padding: 24px;
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 22px;
        }
        .page-title { margin: 0; font-size: 1.6rem; }
        .page-subtitle { margin: 6px 0 0; color: var(--muted); }
        .toolbar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid transparent;
            padding: 10px 14px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 1px 1px rgba(16, 33, 51, 0.04);
            transition: transform 160ms ease, box-shadow 160ms ease, background-color 160ms ease, color 160ms ease;
        }
        .btn-primary {
            background: var(--brand);
            color: #fff;
        }
        .btn-primary:hover { background: var(--brand-strong); }
        .btn-danger {
            background: #fee2e2;
            color: var(--danger);
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 12px 20px rgba(16, 33, 51, 0.08); }
        .card {
            background: var(--surface);
            border: 1px solid rgba(215, 224, 234, 0.95);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .card-pad { padding: 18px; }
        .grid {
            display: grid;
            gap: 18px;
        }
        .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .metric {
            display: grid;
            gap: 8px;
        }
        .metric-label { color: var(--muted); font-size: 0.95rem; }
        .metric-value { font-size: 1.7rem; font-weight: 800; }
        .metric-note { color: var(--muted); font-size: 0.88rem; }
        .section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 28px 0 14px;
        }
        .section-head h2 { margin: 0; font-size: 1.05rem; }
        .section-head p { margin: 0; color: var(--muted); }
        .table-wrap {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }
        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
        }
        th { color: var(--muted); font-size: 0.82rem; text-transform: uppercase; letter-spacing: .02em; }
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 0.82rem;
            background: var(--surface-alt);
            color: var(--muted);
        }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-info { background: #dbeafe; color: #1d4ed8; }
        .form-grid {
            display: grid;
            gap: 14px;
        }
        label { display: grid; gap: 6px; font-weight: 600; }
        input, select, textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 14px;
            background: #fff;
            color: var(--text);
            font: inherit;
        }
        input:focus, select:focus, textarea:focus {
            outline: 2px solid rgba(31, 111, 235, 0.18);
            border-color: var(--brand);
        }
        textarea { min-height: 120px; resize: vertical; }
        .flash {
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .muted { color: var(--muted); }
        .empty {
            padding: 28px;
            text-align: center;
            color: var(--muted);
        }
        .stack { display: grid; gap: 14px; }
        .hero-strip {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            padding: 18px 20px;
            border-radius: var(--radius);
            background: linear-gradient(135deg, rgba(31, 111, 235, 0.10), rgba(34, 197, 94, 0.08));
            border: 1px solid rgba(215, 224, 234, 0.85);
            margin-bottom: 18px;
        }
        .hero-strip strong { display: block; margin-bottom: 4px; }
        .hero-strip .muted { max-width: 800px; }
        .page {
            max-width: 1500px;
            margin: 0 auto;
        }
        .mobile-only { display: none; }
        .chart-box { position: relative; min-height: 240px; }
        .input-error { color: var(--danger); font-size: .85rem; }
        .field-invalid { border-color: #ef4444; background: #fffafa; }
        @media (max-width: 1024px) {
            .app-shell { grid-template-columns: 1fr; }
            .sidebar { border-right: 0; border-bottom: 1px solid var(--border); }
        }
        @media (max-width: 768px) {
            .content { padding: 18px; }
            .grid-4, .grid-3, .grid-2 { grid-template-columns: 1fr; }
            .topbar { flex-direction: column; align-items: stretch; }
            .hero-strip { flex-direction: column; align-items: stretch; }
            .toolbar { width: 100%; }
            .btn { width: 100%; justify-content: center; }
            .mobile-only { display: inline-flex; }
        }
    </style>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark"></div>
            <div>
                <div><?php echo e(config('app.name')); ?></div>
                <div class="muted" style="font-weight: 500; font-size: .85rem;">Orders automation</div>
            </div>
        </div>

        <nav class="nav-group">
            <a class="nav-link <?php echo e(request()->routeIs('dashboard') ? 'active' : ''); ?>" href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
            <a class="nav-link <?php echo e(request()->routeIs('projects.*') ? 'active' : ''); ?>" href="<?php echo e(route('projects.index')); ?>">Projects</a>
            <a class="nav-link <?php echo e(request()->routeIs('orders.*') ? 'active' : ''); ?>" href="<?php echo e(route('orders.index')); ?>">Orders</a>
            <a class="nav-link <?php echo e(request()->routeIs('activity-logs.*') ? 'active' : ''); ?>" href="<?php echo e(route('activity-logs.index')); ?>">Activity Logs</a>
            <a class="nav-link <?php echo e(request()->routeIs('profile.edit') ? 'active' : ''); ?>" href="<?php echo e(route('profile.edit')); ?>">Profile</a>
        </nav>
    </aside>

    <main class="content">
        <div class="page">
            <div class="hero-strip">
                <div>
                    <strong><?php echo e(config('app.name')); ?></strong>
                    <div class="muted">Operations workspace for projects, orders, packing, and shipping.</div>
                </div>
                <div class="toolbar">
                    <a class="btn" href="<?php echo e(route('orders.index')); ?>">View Orders</a>
                    <a class="btn btn-primary" href="<?php echo e(route('orders.create')); ?>">Create Order</a>
                </div>
            </div>
            <div class="topbar">
                <div>
                    <h1 class="page-title"><?php echo $__env->yieldContent('page_title', config('app.name')); ?></h1>
                    <p class="page-subtitle"><?php echo $__env->yieldContent('page_subtitle', 'Production order operations and automation'); ?></p>
                </div>
                <div class="toolbar">
                    <?php echo $__env->yieldContent('page_actions'); ?>
                    <form action="<?php echo e(route('logout')); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <button class="btn btn-danger" type="submit">Logout</button>
                    </form>
                </div>
            </div>

            <?php if(session('status')): ?>
                <div class="flash"><?php echo e(session('status')); ?></div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
        </div>
    </main>
</div>

<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/layouts/app.blade.php ENDPATH**/ ?>