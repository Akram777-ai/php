<?php
/** @var string $content  готовый HTML страницы
 *  @var string $title
 *  @var array  $flash    одноразовые сообщения: ['success' => [...], 'error' => [...]] */
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — Магазин</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; background: #f4f6f8; color: #1f2933; }
        header { background: #1e3a5f; }
        nav { max-width: 960px; margin: 0 auto; padding: 14px 16px; display: flex; gap: 22px; align-items: center; }
        nav a { color: #fff; text-decoration: none; font-weight: 600; }
        nav a:hover { text-decoration: underline; }
        nav .brand { font-size: 1.15rem; margin-right: auto; }
        main { max-width: 960px; margin: 24px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.12); }
        h1 { margin: 0 0 16px; font-size: 1.6rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #e4e7eb; }
        th { background: #eef2f6; font-size: .9rem; }
        td.num, th.num { text-align: right; }
        .btn, button { display: inline-block; padding: 7px 14px; border: 0; border-radius: 6px; background: #2563eb;
            color: #fff; text-decoration: none; font-size: .95rem; cursor: pointer; font-family: inherit; }
        .btn.secondary { background: #64748b; }
        button.danger { background: #dc2626; }
        form.inline { display: inline; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .alert { padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; }
        .alert.success { background: #dcfce7; color: #14532d; }
        .alert.error { background: #fee2e2; color: #7f1d1d; }
        .badge { padding: 2px 9px; border-radius: 99px; font-size: .8rem; }
        .badge.in { background: #dcfce7; color: #14532d; }
        .badge.out { background: #fee2e2; color: #7f1d1d; }
        label { display: block; margin-bottom: 14px; font-weight: 600; }
        input[type=text], select { width: 100%; padding: 8px 10px; margin-top: 4px; border: 1px solid #cbd2d9;
            border-radius: 6px; font-size: 1rem; font-family: inherit; }
        .filters { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; align-items: end; }
        .filters input[type=text] { width: 260px; margin-top: 0; }
        .filters select { width: 190px; margin-top: 0; }
        p.err { color: #b91c1c; margin: -8px 0 12px; font-size: .9rem; }
        dl { display: grid; grid-template-columns: 140px 1fr; gap: 8px 12px; }
        dt { color: #52606d; } dd { margin: 0; }
        footer { text-align: center; color: #7b8794; font-size: .85rem; padding: 24px 0; }
        .muted { color: #7b8794; }
    </style>
</head>
<body>
<header>
    <nav>
        <a class="brand" href="/products">Магазин</a>
        <a href="/products">Товары</a>
        <a href="/products/create">Добавить товар</a>
    </nav>
</header>
<main>
<?php foreach (['success', 'error'] as $type): ?>
    <?php foreach ($flash[$type] ?? [] as $message): ?>
        <div class="alert <?= e($type) ?>"><?= e($message) ?></div>
    <?php endforeach; ?>
<?php endforeach; ?>
<?= $content ?>
</main>
<footer>Лабораторная работа №13 · вариант 3 «Магазин»</footer>
</body>
</html>
