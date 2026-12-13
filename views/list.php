<?php
$copy = [
    'items' => ['Pantau saldo stok dan kelola informasi setiap barang.', 'Cari nama, SKU, atau lokasi rak'],
    'categories' => ['Kelompokkan barang agar inventaris mudah ditelusuri.', 'Cari kategori atau deskripsi'],
    'suppliers' => ['Kelola kontak dan informasi pemasok barang.', 'Cari nama, kontak, atau alamat'],
    'movements' => ['Telusuri penerimaan dan pengeluaran stok.', 'Cari nama barang, SKU, atau catatan'],
];
[$description, $placeholder] = $copy[$page];
$paging = array_filter($filters, fn ($value) => $value !== '' && $value !== 0);
$isFiltered = (bool) $paging;
$tableHeaders = match ($page) {
    'items' => ['Barang', 'Kategori', 'Pemasok', 'Lokasi', 'Stok', 'Status', 'Aksi'],
    'categories' => ['Kategori', 'Deskripsi', 'Jenis barang', 'Aksi'],
    'suppliers' => ['Pemasok', 'Kontak', 'Alamat', 'Jenis barang', 'Aksi'],
    'movements' => ['Barang', 'Waktu', 'Jenis', 'Jumlah', 'Saldo', 'Catatan'],
};
?>
<div class="page-heading">
    <div><h1><?= e($title) ?></h1><p><?= e($description) ?></p></div>
    <a class="btn btn-primary" href="<?= e(linkTo($page, ['mode' => 'new'])) ?>"><?= icon('plus') ?>
        <?= $page === 'movements' ? 'Catat mutasi' : 'Tambah ' . e($label) ?></a>
</div>
<section class="surface list-panel" aria-label="Daftar <?= e($label) ?>">
    <form action="?" class="filters" method="get" role="search" aria-label="Cari <?= e($label) ?>">
        <input type="hidden" name="page" value="<?= e($page) ?>">
        <div class="filter-search">
            <label class="visually-hidden" for="q">Kata kunci</label>
            <?= icon('search') ?><input class="form-control" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e($placeholder) ?>" maxlength="100">
        </div>
        <?php if ($page === 'items'): ?>
            <label class="visually-hidden" for="category">Kategori</label>
            <select class="form-select" id="category" name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['id']) ?>" <?= (int) $category['id'] === $filters['category'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <?php if ($statuses): ?>
            <label class="visually-hidden" for="status"><?= $page === 'movements' ? 'Jenis mutasi' : 'Status stok' ?></label>
            <select class="form-select" id="status" name="status">
                <option value=""><?= $page === 'movements' ? 'Semua jenis' : 'Semua status' ?></option>
                <?php foreach ($statuses as $value => $status): ?>
                    <option value="<?= e($value) ?>" <?= $value === $filters['status'] ? 'selected' : '' ?>><?= e($status) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="btn btn-outline-secondary" type="submit">Cari</button>
        <?php if ($isFiltered): ?><a class="btn btn-link" href="<?= e(linkTo($page)) ?>">Reset</a><?php endif; ?>
    </form>
    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="metric-icon"><?= icon($isFiltered ? 'search' : 'inbox') ?></span>
            <h2><?= $isFiltered ? 'Tidak ada hasil' : 'Belum ada data' ?></h2>
            <p><?= $isFiltered ? 'Coba kata kunci atau filter yang berbeda.' : 'Data akan tampil setelah Anda menambahkannya.' ?></p>
        </div>
    <?php else: ?>
        <table class="table app-table <?= e($page) ?>-table">
            <caption class="visually-hidden">Daftar <?= e($label) ?></caption>
            <thead><tr><?php foreach ($tableHeaders as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td class="row-primary">
                        <?php if ($page === 'items'): ?>
                            <a href="<?= e(linkTo($page, ['mode' => 'details', 'id' => $row['id']])) ?>"><?= e($row['name']) ?></a>
                        <?php else: ?><strong><?= e($row['name']) ?></strong><?php endif; ?>
                        <?php if (isset($row['sku'])): ?><small class="sku"><?= e($row['sku']) ?></small><?php endif; ?>
                    </td>
                    <?php if ($page === 'items'): ?>
                        <td data-label="Kategori"><?= e($row['category']) ?></td>
                        <td data-label="Pemasok"><?= e($row['supplier']) ?></td>
                        <td data-label="Lokasi"><span class="rack"><?= e($row['location']) ?></span></td>
                        <td data-label="Stok"><span class="nowrap"><strong><?= number($row['stock']) ?></strong> <?= e($row['unit']) ?></span></td>
                        <td data-label="Status"><?= stockBadge($row) ?></td>
                    <?php elseif ($page === 'movements'): ?>
                        <td data-label="Waktu"><span class="nowrap"><?= e(dateLabel($row['created_at'])) ?></span><small><?= e(substr($row['created_at'], 11, 5)) ?> WIB</small></td>
                        <td data-label="Jenis"><span class="stock-badge <?= $row['direction'] === 'in' ? 'stock-safe' : 'stock-low' ?>"><?= $row['direction'] === 'in' ? 'Masuk' : 'Keluar' ?></span></td>
                        <td data-label="Jumlah"><span class="nowrap"><?= $row['direction'] === 'in' ? '+' : '-' ?><?= number($row['quantity']) ?> <?= e($row['unit']) ?></span></td>
                        <td data-label="Saldo"><strong><?= number($row['stock_after']) ?></strong></td>
                        <td data-label="Catatan"><span><?= e($row['note']) ?><small><?= e($row['operator']) ?></small></span></td>
                    <?php elseif ($page === 'categories'): ?>
                        <td data-label="Deskripsi"><?= e($row['description'] ?: 'Kosong') ?></td>
                        <td data-label="Jenis barang"><?= number($row['item_count']) ?></td>
                    <?php else: ?>
                        <td data-label="Kontak"><span><?= e($row['phone'] ?: 'Tanpa telepon') ?><small><?= e($row['email']) ?></small></span></td>
                        <td data-label="Alamat"><?= e($row['address'] ?: 'Kosong') ?></td>
                        <td data-label="Jenis barang"><?= number($row['item_count']) ?></td>
                    <?php endif; ?>
                    <?php if ($page !== 'movements'): ?>
                        <td class="cell-actions" data-label="Aksi">
                            <div class="row-actions">
                                <a class="icon-button" href="<?= e(linkTo($page, ['mode' => 'edit', 'id' => $row['id']])) ?>"
                                   aria-label="Edit <?= e($row['name']) ?>" title="Edit"><?= icon('pencil') ?></a>
                                <a class="icon-button delete-action" href="<?= e(linkTo($page, ['mode' => 'delete', 'id' => $row['id']])) ?>"
                                   aria-label="Hapus <?= e($row['name']) ?>" title="Hapus"><?= icon('trash') ?></a>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <div class="list-footer">
        <span><?= $total ? number($offset + 1) . ' sampai ' . number($offset + count($rows)) . ' dari ' . number($total) : '0' ?> data</span>
        <?php if ($lastPage > 1): ?>
            <nav class="pager" aria-label="Halaman hasil">
                <?php if ($currentPage > 1): ?>
                    <a class="icon-button" href="<?= e(linkTo($page, $paging + ['p' => $currentPage - 1])) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left') ?></a>
                <?php endif; ?>
                <span>Halaman <?= number($currentPage) ?> / <?= number($lastPage) ?></span>
                <?php if ($currentPage < $lastPage): ?>
                    <a class="icon-button" href="<?= e(linkTo($page, $paging + ['p' => $currentPage + 1])) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right') ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
