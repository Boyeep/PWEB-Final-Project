<?php
$description = match ($page) {
    'items' => $id ? 'Perbarui identitas, penempatan, atau batas minimum barang.'
        : 'Daftarkan barang baru sebelum mencatat stok masuk.',
    'categories' => 'Kelompokkan barang berdasarkan fungsi atau jenisnya.',
    'suppliers' => 'Simpan kontak untuk memudahkan pengadaan berikutnya.',
    'movements' => 'Catat barang masuk atau keluar. Saldo diperbarui setelah data disimpan.',
};
$formParams = $id ? ['mode' => $mode, 'id' => $id] : ['mode' => $mode];
?>
<a class="back-link" href="<?= e(linkTo($page)) ?>"><?= icon('arrow-left') ?> Kembali ke <?= e(strtolower(ROUTES[$page])) ?></a>
<div class="page-heading"><div><h1><?= e($title) ?></h1><p><?= e($description) ?></p></div></div>
<section class="surface editor-panel" aria-label="Formulir <?= e($label) ?>">
    <?php if (!empty($errors['_form'])): ?><div class="alert alert-danger" role="alert"><?= e($errors['_form']) ?></div><?php endif; ?>
    <form method="post" action="<?= e(linkTo($page, $formParams)) ?>" data-validate>
        <?= csrfInput() ?>
        <?php if ($page === 'movements'): ?><input type="hidden" name="request_key" value="<?= e($requestKey) ?>"><?php endif; ?>
        <div class="row g-4">
            <?php foreach ($fields as $key => [$field, $type, $max, $required, $placeholder]): ?>
                <?php
                $invalid = isset($errors[$key]);
                $value = $values[$key] ?? '';
                $wide = $type === 'textarea';
                $attrs = ($required ? 'required ' : '') . 'aria-describedby="' . e($key) . '-feedback'
                    . ($key === 'item_id' ? ' item-stock' : '') . '"' . ($invalid ? ' aria-invalid="true"' : '');
                ?>
                <div class="<?= $wide ? 'col-12' : 'col-12 col-md-6' ?>">
                    <label class="form-label" for="<?= e($key) ?>"><?= e($field) ?><?= $required ? '<span aria-hidden="true"> *</span>' : '' ?></label>
                    <?php if (isset($choices[$type])): ?>
                        <select class="form-select <?= $invalid ? 'is-invalid' : '' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" <?= $attrs ?>>
                            <option value=""><?= e($placeholder) ?></option>
                            <?php foreach ($choices[$type] as $choice): ?>
                                <option value="<?= e($choice['id']) ?>" <?= (string) $value === (string) $choice['id'] ? 'selected' : '' ?>
                                    <?= isset($choice['stock']) ? 'data-stock="' . e($choice['stock']) . '" data-unit="' . e($choice['unit']) . '"' : '' ?>>
                                    <?= e($choice['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'textarea'): ?>
                        <textarea class="form-control <?= $invalid ? 'is-invalid' : '' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>"
                                  maxlength="<?= $max ?>" rows="3" placeholder="<?= e($placeholder) ?>" <?= $attrs ?>><?= e($value) ?></textarea>
                    <?php else: ?>
                        <input class="form-control <?= $invalid ? 'is-invalid' : '' ?>" id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($type) ?>"
                               value="<?= e($value) ?>" placeholder="<?= e($placeholder) ?>" <?= $attrs ?>
                               <?= $type === 'number' ? 'min="' . ($key === 'quantity' ? 1 : 0) . '" max="' . STOCK_LIMIT . '" step="1"' : 'maxlength="' . $max . '"' ?>
                               <?= $key === 'sku' ? 'pattern="[A-Za-z0-9][A-Za-z0-9\-]{1,31}"' : '' ?>>
                    <?php endif; ?>
                    <div class="invalid-feedback" id="<?= e($key) ?>-feedback"><?= e($errors[$key] ?? match ($key) {
                        'sku' => 'Gunakan 2 sampai 32 karakter berupa huruf, angka, atau tanda hubung.',
                        'quantity' => 'Masukkan jumlah bulat yang valid, minimal 1.',
                        'min_stock' => 'Masukkan stok minimum dari 0 sampai 9.999.999.',
                        'email' => 'Masukkan alamat email yang valid.',
                        default => "$field wajib diisi.",
                    }) ?></div>
                    <?php if ($key === 'item_id'): ?><p id="item-stock" class="field-help" aria-live="polite"></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($page === 'items' || $page === 'movements'): ?>
        <p class="form-callout"><?= icon('info-circle') ?> <?= $page === 'items'
            ? 'Saldo barang diperbarui melalui menu Mutasi stok.'
            : 'Catatan mutasi tersimpan dalam riwayat. Gunakan mutasi baru jika saldo perlu dikoreksi.' ?></p>
        <?php endif; ?>
        <div class="form-footer">
            <a class="btn btn-outline-secondary" href="<?= e(linkTo($page)) ?>">Batal</a>
            <button class="btn btn-primary" type="submit"><?= icon('check-circle') ?> <?= $id ? 'Simpan perubahan' : 'Simpan ' . e($label) ?></button>
        </div>
    </form>
</section>
