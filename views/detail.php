<a class="back-link" href="<?= e(linkTo('items')) ?>"><?= icon('arrow-left') ?> Kembali ke data barang</a>
<div class="page-heading">
    <div><h1><?= e($record['name']) ?></h1><p><?= e($record['sku']) ?> &middot; <?= e($record['category']) ?></p></div>
    <a class="btn btn-primary" href="<?= e(linkTo('items', ['mode' => 'edit', 'id' => $record['id']])) ?>"><?= icon('pencil') ?> Edit barang</a>
</div>
<div class="detail-grid">
    <section class="surface editor-panel">
        <h2>Informasi barang</h2>
        <dl class="record-details">
            <div><dt>Kode SKU</dt><dd><?= e($record['sku']) ?></dd></div>
            <div><dt>Kategori</dt><dd><?= e($record['category']) ?></dd></div>
            <div><dt>Pemasok</dt><dd><?= e($record['supplier']) ?></dd></div>
            <div><dt>Lokasi rak</dt><dd><?= e($record['location']) ?></dd></div>
            <div><dt>Stok tersedia</dt><dd><?= number($record['stock']) ?> <?= e($record['unit']) ?> <?= stockBadge($record) ?></dd></div>
            <div><dt>Stok minimum</dt><dd><?= number($record['min_stock']) ?> <?= e($record['unit']) ?></dd></div>
        </dl>
    </section>
    <section class="surface attention-panel">
        <div class="panel-heading"><div><h2>Mutasi terakhir</h2><p>Hingga 8 transaksi terbaru untuk barang ini</p></div></div>
        <?php if (!$history): ?><p class="empty-text">Belum ada riwayat mutasi.</p><?php endif; ?>
        <ul class="attention-list">
            <?php foreach ($history as $movement): ?>
                <li class="history-row">
                    <span class="mini-icon"><?= icon($movement['direction'] === 'in' ? 'arrow-down-left' : 'arrow-up-right') ?></span>
                    <span class="attention-name"><strong><?= e($movement['note']) ?></strong><small><?= e(dateLabel($movement['created_at'])) ?> &middot; <?= e($movement['operator']) ?></small></span>
                    <strong class="nowrap"><?= $movement['direction'] === 'in' ? '+' : '-' ?><?= number($movement['quantity']) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
