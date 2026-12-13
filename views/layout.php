<?php require __DIR__ . '/components.php'; ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/icons.css">
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Lewati ke konten</a>
<?php if ($user): ?>
    <div class="workspace">
        <aside class="sidebar" id="navigation">
            <a class="brand" href="<?= e(linkTo('dashboard')) ?>">
                <span class="brand-icon"><?= icon('boxes') ?></span>
                <span><strong><?= e(APP_NAME) ?></strong><small>Manajemen inventaris</small></span>
            </a>
            <nav aria-label="Menu utama">
                <p class="nav-caption">Ruang kerja</p>
                <?php $navigation = ['dashboard' => 'grid-1x2', 'items' => 'box-seam', 'categories' => 'tags', 'suppliers' => 'truck', 'movements' => 'arrow-left-right']; ?>
                <?php foreach ($navigation as $route => $glyph): ?>
                    <a class="nav-link <?= ($page ?? '') === $route ? 'is-active' : '' ?>" href="<?= e(linkTo($route)) ?>"
                       <?= ($page ?? '') === $route ? 'aria-current="page"' : '' ?>><?= icon($glyph) ?><?= e(ROUTES[$route]) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-foot">
                <form action="<?= e(linkTo('logout')) ?>" method="post">
                    <?= csrfInput() ?>
                    <button type="submit" class="nav-link signout"><?= icon('box-arrow-right') ?> Keluar</button>
                </form>
            </div>
        </aside>
        <div class="content-shell">
            <header class="topbar">
                <div class="top-path">
                    <button class="icon-button mobile-menu" type="button" data-menu aria-expanded="false" aria-controls="navigation" aria-label="Buka menu"><?= icon('list') ?></button>
                    <span class="top-brand"><?= e(APP_NAME) ?></span>
                    <span class="top-separator">/</span>
                    <strong><?= e(ROUTES[$page ?? 'dashboard'] ?? APP_NAME) ?></strong>
                </div>
                <div class="top-account" title="<?= e($user['email']) ?>">
                    <span class="avatar"><?= icon('person') ?></span>
                    <span><?= e($user['name']) ?></span>
                </div>
            </header>
            <main class="content" id="main">
                <?php if ($notice): ?><div class="alert notice" role="status"><?= icon('check-circle') ?> <?= e($notice) ?></div><?php endif; ?>
                <?php require __DIR__ . '/' . $view . '.php'; ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <main id="main">
        <?php require __DIR__ . '/' . $view . '.php'; ?>
    </main>
<?php endif; ?>
</body>
</html>
