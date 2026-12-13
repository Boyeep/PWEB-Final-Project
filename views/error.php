<section class="surface error-page">
    <span class="metric-icon metric-alert"><?= icon('exclamation-circle') ?></span>
    <h1><?= e($title) ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= e(linkTo($user ? 'dashboard' : 'login')) ?>"><?= icon('arrow-left') ?> <?= $user ? 'Ke dasbor' : 'Ke halaman masuk' ?></a>
</section>
