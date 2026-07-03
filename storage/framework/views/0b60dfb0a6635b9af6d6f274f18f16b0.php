<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e(config('app.name')); ?></title>
    <style>
        :root {
            --bg: #eff4f9;
            --surface: rgba(255, 255, 255, 0.95);
            --text: #102133;
            --muted: #5f7088;
            --brand: #1f6feb;
            --brand-strong: #1655c2;
            --brand-soft: #dbeafe;
            --border: #d7e0ea;
            --danger: #c53030;
            --shadow: 0 24px 60px rgba(16, 33, 51, 0.14);
            --radius: 22px;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body {
            font-family: "Avenir Next", "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(31, 111, 235, 0.18), transparent 26%),
                radial-gradient(circle at bottom right, rgba(34, 197, 94, 0.14), transparent 22%),
                linear-gradient(180deg, #f8fbfe 0%, var(--bg) 100%);
        }
        a { color: inherit; text-decoration: none; }
        .guest-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
        }
        .guest-hero, .guest-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px;
        }
        .guest-hero {
            color: #0f172a;
        }
        .hero-card {
            max-width: 620px;
            width: 100%;
            padding: 32px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            margin-bottom: 20px;
        }
        .brand-mark {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--brand), #49a6ff);
            box-shadow: var(--shadow);
        }
        .hero-title {
            font-size: clamp(2.4rem, 4vw, 4.4rem);
            line-height: .95;
            margin: 0 0 16px;
            letter-spacing: -0.05em;
        }
        .hero-copy { color: var(--muted); max-width: 56ch; font-size: 1.06rem; line-height: 1.65; }
        .hero-points { display: grid; gap: 12px; margin-top: 28px; }
        .point {
            display: flex;
            gap: 12px;
            padding: 14px 16px;
            background: rgba(255,255,255,0.6);
            border: 1px solid rgba(215, 224, 234, 0.9);
            border-radius: 16px;
            backdrop-filter: blur(10px);
        }
        .point strong { display: block; margin-bottom: 4px; }
        .point span { color: var(--muted); font-size: .95rem; }
        .panel-card {
            width: min(100%, 500px);
            padding: 30px;
            background: var(--surface);
            border: 1px solid rgba(215, 224, 234, 0.95);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .page-title { margin: 0; font-size: 1.8rem; letter-spacing: -0.03em; }
        .page-subtitle { margin: 8px 0 0; color: var(--muted); }
        .form-grid { display: grid; gap: 14px; margin-top: 22px; }
        .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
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
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid transparent;
            padding: 11px 16px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            background: var(--surface);
            color: var(--text);
            transition: transform 160ms ease, box-shadow 160ms ease, background-color 160ms ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 12px 20px rgba(16, 33, 51, 0.08); }
        .btn-primary { background: var(--brand); color: #fff; }
        .btn-primary:hover { background: var(--brand-strong); }
        .toolbar { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 6px; }
        .muted { color: var(--muted); }
        .flash {
            padding: 12px 14px;
            border-radius: 12px;
            margin-top: 18px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .error-list {
            padding: 12px 14px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: var(--danger);
        }
        .input-error { color: var(--danger); font-size: .85rem; }
        .field-invalid { border-color: #ef4444; background: #fffafa; }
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
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<div class="guest-shell">
    <section class="guest-hero">
        <div class="hero-card">
            <div class="brand">
                <div class="brand-mark"></div>
                <div>
                    <div><?php echo e(config('app.name')); ?></div>
                    <div class="muted" style="font-weight: 500; font-size: .85rem;">Operations frontend</div>
                </div>
            </div>
            <h1 class="hero-title">Keep the order flow moving without losing track.</h1>
            <p class="hero-copy">
                Manage projects, create orders, update packaging, and prepare labels from one clean interface.
                The frontend is now split into a proper public and authenticated experience.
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
                <h2 class="page-title"><?php echo $__env->yieldContent('page_title', config('app.name')); ?></h2>
                <p class="page-subtitle"><?php echo $__env->yieldContent('page_subtitle', 'Access the workspace'); ?></p>
                <?php if($errors->any()): ?>
                    <div class="error-list" style="margin-top:18px;">
                        <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div><?php echo e($error); ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
                <?php if(session('status')): ?>
                    <div class="flash"><?php echo e(session('status')); ?></div>
                <?php endif; ?>
                <?php echo $__env->yieldContent('content'); ?>
            </div>
        </div>
    </section>
</div>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Users\Dell Inspiron\OneDrive\Documents\Plantsguru\resources\views/layouts/guest.blade.php ENDPATH**/ ?>