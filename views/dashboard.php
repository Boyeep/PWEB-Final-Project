<section class="dashboard-hero" aria-labelledby="dashboard-title">
    <div class="hero-content">
        <p class="section-kicker"><?= icon('calendar3') ?> <?= e(dateLabel($today->format('Y-m-d'))) ?></p>
        <h1 id="dashboard-title">Ringkasan inventaris</h1>
        <p>Lihat kondisi stok dan aktivitas gudang dalam satu tempat.</p>
        <a class="btn btn-light" href="<?= e(linkTo('movements', ['mode' => 'new'])) ?>"><?= icon('plus') ?> Catat mutasi</a>
    </div>
</section>
<section class="summary-grid" aria-label="Ringkasan data">
    <?php $metrics = [
        ['items', [], 'box-seam', 'Jenis barang', 'SKU terdaftar'],
        ['categories', [], 'tags', 'Kategori', 'Kelompok barang'],
        ['suppliers', [], 'truck', 'Pemasok', 'Mitra pengadaan'],
        ['attention', ['status' => 'attention'], 'exclamation-circle', 'Perlu perhatian', 'Stok menipis atau habis'],
    ]; ?>
    <?php foreach ($metrics as [$key, $params, $glyph, $label, $caption]): ?>
        <a class="summary-card" href="<?= e(linkTo($key === 'attention' ? 'items' : $key, $params)) ?>">
            <span class="metric-icon <?= $key === 'attention' ? 'metric-alert' : '' ?>"><?= icon($glyph) ?></span>
            <span class="metric-link"><?= icon('arrow-up-right') ?></span>
            <span class="metric-label"><?= e($label) ?></span>
            <strong class="metric-number"><?= number($stats[$key]) ?></strong>
            <span class="metric-caption"><?= e($caption) ?></span>
        </a>
    <?php endforeach; ?>
</section>
<section class="dashboard-grid" aria-label="Aktivitas gudang">
    <article class="surface chart-panel">
        <div class="panel-heading">
            <div><h2>Aktivitas mutasi</h2><p>Jumlah transaksi dalam 7 hari terakhir</p></div>
            <a class="text-link" href="<?= e(linkTo('movements')) ?>">Riwayat <?= icon('arrow-up-right') ?></a>
        </div>
        <div class="legend"><span><i></i> Masuk</span><span><i></i> Keluar</span></div>
        <?php
        $counts = array_merge(...array_map('array_values', array_values($chart)));
        $scale = max(4, max($counts));
        ?>
        <ol class="chart" aria-label="Grafik jumlah mutasi harian">
            <?php foreach ($chart as $day => $flows): ?>
                <li title="<?= e(dateLabel($day) . ': ' . $flows['in'] . ' masuk, ' . $flows['out'] . ' keluar') ?>">
                    <div class="chart-bars">
                        <progress value="<?= $flows['in'] ?>" max="<?= $scale ?>" aria-label="<?= e(dateLabel($day, 'short')) ?>: <?= $flows['in'] ?> transaksi masuk"></progress>
                        <progress class="out" value="<?= $flows['out'] ?>" max="<?= $scale ?>" aria-label="<?= e(dateLabel($day, 'short')) ?>: <?= $flows['out'] ?> transaksi keluar"></progress>
                    </div>
                    <span><?= e(dateLabel($day, 'weekday')) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </article>
    <article class="surface attention-panel">
        <div class="panel-heading">
            <div><h2>Stok perlu perhatian</h2><p>Barang yang perlu diisi ulang</p></div>
            <a class="text-link" href="<?= e(linkTo('items', ['status' => 'attention'])) ?>">Lihat semua <?= icon('arrow-up-right') ?></a>
        </div>
        <?php if (!$low): ?><p class="empty-text"><?= icon('check-circle') ?> Semua barang berada di atas stok minimum.</p><?php endif; ?>
        <ul class="attention-list">
            <?php foreach ($low as $item): ?>
                <li>
                    <a href="<?= e(linkTo('items', ['mode' => 'details', 'id' => $item['id']])) ?>">
                        <span class="mini-icon"><?= icon('box-seam') ?></span>
                        <span class="attention-name"><strong><?= e($item['name']) ?></strong><small><?= e($item['sku']) ?> &middot; <?= number($item['stock']) ?> <?= e($item['unit']) ?> tersisa</small></span>
                        <?= stockBadge($item) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </article>
</section>
