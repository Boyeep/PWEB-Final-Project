<a class="back-link" href="<?= e(linkTo($page)) ?>"><?= icon('arrow-left') ?> Kembali ke <?= e(strtolower(ROUTES[$page])) ?></a>
<div class="page-heading"><div><h1><?= e($title) ?></h1></div></div>
<section class="surface editor-panel delete-panel">
    <span class="metric-icon metric-alert"><?= icon('trash') ?></span>
    <h2>Hapus <?= e($record['name']) ?>?</h2>
    <p class="muted">Data yang dihapus tidak dapat dipulihkan.</p>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form action="<?= e(linkTo($page, ['mode' => 'delete', 'id' => $record['id']])) ?>" method="post" class="form-footer">
        <?= csrfInput() ?>
        <a class="btn btn-outline-secondary" href="<?= e(linkTo($page)) ?>">Batal</a>
        <button class="btn btn-danger" type="submit"><?= icon('trash') ?> Hapus <?= e($label) ?></button>
    </form>
</section>
