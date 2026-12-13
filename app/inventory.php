<?php
declare(strict_types=1);

function masters(PDO $db): array
{
    return [
        'categories' => query($db, 'SELECT id, name FROM categories ORDER BY name')->fetchAll(),
        'suppliers' => query($db, 'SELECT id, name FROM suppliers ORDER BY name')->fetchAll(),
    ];
}

function fieldsFor(string $page): array
{
    return match ($page) {
        'items' => [
            'sku' => ['Kode SKU', 'text', 32, true, 'CTH-001'],
            'name' => ['Nama barang', 'text', 100, true, 'Contoh: Buku Catatan A5'],
            'category_id' => ['Kategori', 'categories', 0, true, 'Pilih kategori'],
            'supplier_id' => ['Pemasok', 'suppliers', 0, true, 'Pilih pemasok'],
            'unit' => ['Satuan', 'units', 0, true, 'Pilih satuan'],
            'min_stock' => ['Stok minimum', 'number', 0, true, '0'],
            'location' => ['Lokasi rak', 'text', 40, true, 'Contoh: A-01'],
        ],
        'categories' => [
            'name' => ['Nama kategori', 'text', 70, true, 'Contoh: Alat Tulis'],
            'description' => ['Deskripsi', 'textarea', 200, false, 'Jelaskan fungsi kategori'],
        ],
        'suppliers' => [
            'name' => ['Nama pemasok', 'text', 100, true, 'Contoh: CV Mitra Kantor'],
            'phone' => ['Nomor telepon', 'tel', 24, false, 'Contoh: 0315550123'],
            'email' => ['Email', 'email', 150, false, 'Contoh: pesanan@contoh.test'],
            'address' => ['Alamat', 'textarea', 200, false, 'Kota atau alamat lengkap'],
        ],
        'movements' => [
            'item_id' => ['Barang', 'items', 0, true, 'Pilih barang'],
            'direction' => ['Jenis mutasi', 'directions', 0, true, 'Pilih jenis mutasi'],
            'quantity' => ['Jumlah', 'number', 0, true, 'Contoh: 10'],
            'note' => ['Catatan', 'textarea', 200, true, 'Contoh: Penerimaan barang dari pemasok'],
        ],
    };
}

function recordChoices(PDO $db, string $page): array
{
    if ($page === 'items') {
        return masters($db) + ['units' => array_map(fn ($unit) => ['id' => $unit, 'name' => $unit], UNITS)];
    }
    if ($page === 'movements') {
        return [
            'items' => query($db, "SELECT id, CONCAT(sku, ' / ', name) AS name, stock, unit FROM items ORDER BY name")->fetchAll(),
            'directions' => [['id' => 'in', 'name' => 'Stok masuk'], ['id' => 'out', 'name' => 'Stok keluar']],
        ];
    }
    return [];
}

function validateRecord(array $fields, array $choices): array
{
    $values = $errors = [];
    foreach ($fields as $key => [$label, $type, $max, $required]) {
        $value = readString($_POST, $key);
        $values[$key] = $key === 'sku' ? strtoupper($value) : $value;
        if ($value === '') {
            if ($required) {
                $errors[$key] = "$label wajib diisi.";
            }
        } elseif (isset($choices[$type])) {
            $ids = array_map('strval', array_column($choices[$type], 'id'));
            if (!in_array($value, $ids, true)) {
                $errors[$key] = "Pilih $label yang tersedia.";
            }
        } elseif ($max > 0 && mb_strlen($value) > $max) {
            $errors[$key] = "$label maksimal $max karakter.";
        } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = 'Gunakan alamat email yang valid.';
        } elseif ($type === 'tel' && !preg_match('/\A[+0-9][0-9(). -]{5,23}\z/D', $value)) {
            $errors[$key] = 'Gunakan nomor telepon yang valid.';
        } elseif ($type === 'number' && (!preg_match('/\A[0-9]{1,7}\z/D', $value) || ($key === 'quantity' && (int) $value === 0))) {
            $errors[$key] = $key === 'quantity' ? 'Jumlah harus 1 sampai 9.999.999.' : 'Stok minimum harus 0 sampai 9.999.999.';
        } elseif ($key === 'sku' && !preg_match('/\A[A-Za-z0-9][A-Za-z0-9-]{1,31}\z/D', $value)) {
            $errors[$key] = 'Gunakan 2 sampai 32 karakter berupa huruf, angka, atau tanda hubung.';
        }
    }
    return [$values, $errors];
}

function findRecord(PDO $db, string $page, int $id): array
{
    $sql = $page === 'items' ? 'SELECT i.*, c.name AS category, s.name AS supplier
        FROM items i JOIN categories c ON c.id = i.category_id JOIN suppliers s ON s.id = i.supplier_id WHERE i.id = ?'
        : "SELECT * FROM $page WHERE id = ?";
    return query($db, $sql, [$id])->fetch() ?: fail404();
}

function saveRecord(PDO $db, string $table, array $values, int $id): void
{
    $columns = array_keys($values);
    if ($id) {
        $set = implode(', ', array_map(fn ($column) => "$column = ?", $columns));
        $updated = query($db, "UPDATE $table SET $set WHERE id = ?", [...array_values($values), $id]);
        if (!$updated->rowCount() && !query($db, "SELECT id FROM $table WHERE id = ?", [$id])->fetchColumn()) {
            throw new DomainException('Data sudah tidak tersedia.');
        }
        return;
    }
    $names = implode(', ', $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    query($db, "INSERT INTO $table ($names) VALUES ($placeholders)", array_values($values));
}

function recordMovement(PDO $db, array $values, int $user, string $requestKey): void
{
    $db->beginTransaction();
    try {
        $item = query($db, 'SELECT stock FROM items WHERE id = ? FOR UPDATE', [$values['item_id']])->fetch();
        if (!$item) {
            throw new DomainException('Barang tidak tersedia.');
        }
        $previous = query($db, 'SELECT user_id, item_id, direction, quantity, note FROM stock_movements WHERE request_key = ?', [$requestKey])->fetch();
        if ($previous) {
            if ((int) $previous['user_id'] !== $user || (int) $previous['item_id'] !== (int) $values['item_id']
                || $previous['direction'] !== $values['direction'] || (int) $previous['quantity'] !== (int) $values['quantity']
                || $previous['note'] !== $values['note']) {
                throw new DomainException('Formulir sudah dipakai. Buka kembali formulir mutasi.');
            }
        } else {
            $quantity = (int) $values['quantity'];
            $after = (int) $item['stock'] + ($values['direction'] === 'in' ? $quantity : -$quantity);
            if ($after < 0) {
                throw new DomainException('Jumlah stok keluar melebihi stok tersedia (' . number($item['stock']) . ').');
            }
            if ($after > STOCK_LIMIT) {
                throw new DomainException('Saldo stok maksimal 9.999.999.');
            }
            query($db, 'UPDATE items SET stock = ? WHERE id = ?', [$after, $values['item_id']]);
            query($db, 'INSERT INTO stock_movements (item_id, user_id, direction, quantity, stock_after, note, request_key)
                VALUES (?, ?, ?, ?, ?, ?, ?)', [
                $values['item_id'], $user, $values['direction'], $quantity, $after, $values['note'], $requestKey,
            ]);
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function stockStatus(array $item): string
{
    return (int) $item['stock'] === 0 ? 'empty' : ((int) $item['stock'] <= (int) $item['min_stock'] ? 'low' : 'safe');
}

function searchRecords(PDO $db, string $page, array $filters, int $requestedPage): array
{
    [$select, $from, $searchColumns, $order] = match ($page) {
        'items' => ['i.*, c.name AS category, s.name AS supplier',
            'items i JOIN categories c ON c.id = i.category_id JOIN suppliers s ON s.id = i.supplier_id',
            ['i.name', 'i.sku', 'i.location'], 'i.id DESC'],
        'categories' => ['c.*, (SELECT COUNT(*) FROM items WHERE category_id = c.id) AS item_count',
            'categories c', ['c.name', 'c.description'], 'c.name, c.id'],
        'suppliers' => ['s.*, (SELECT COUNT(*) FROM items WHERE supplier_id = s.id) AS item_count',
            'suppliers s', ['s.name', 's.email', 's.address', 's.phone'], 's.name, s.id'],
        'movements' => ['m.*, i.name, i.sku, i.unit, u.name AS operator',
            'stock_movements m JOIN items i ON i.id = m.item_id JOIN users u ON u.id = m.user_id',
            ['i.name', 'i.sku', 'm.note'], 'm.created_at DESC, m.id DESC'],
    };
    $conditions = $parameters = [];
    if ($filters['q'] !== '') {
        $term = '%' . strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions[] = '(' . implode(' OR ', array_map(fn ($column) => "$column LIKE ? ESCAPE '!'", $searchColumns)) . ')';
        $parameters = array_fill(0, count($searchColumns), $term);
    }
    if ($page === 'items' && $filters['category'] > 0) {
        $conditions[] = 'i.category_id = ?';
        $parameters[] = $filters['category'];
    }
    $status = match ([$page, $filters['status']]) {
        ['items', 'attention'] => '(i.stock = 0 OR i.stock <= i.min_stock)',
        ['items', 'low'] => 'i.stock > 0 AND i.stock <= i.min_stock',
        ['items', 'safe'] => 'i.stock > i.min_stock',
        ['items', 'empty'] => 'i.stock = 0',
        ['movements', 'in'], ['movements', 'out'] => 'm.direction = ?',
        default => '',
    };
    if ($status !== '') {
        $conditions[] = $status;
        if ($page === 'movements') {
            $parameters[] = $filters['status'];
        }
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $total = (int) query($db, "SELECT COUNT(*) FROM $from$where", $parameters)->fetchColumn();
    $perPage = 8;
    $lastPage = max(1, (int) ceil($total / $perPage));
    $currentPage = min($lastPage, max(1, $requestedPage));
    $offset = ($currentPage - 1) * $perPage;
    $rows = query($db, "SELECT $select FROM $from$where ORDER BY $order LIMIT $perPage OFFSET $offset", $parameters)->fetchAll();
    return compact('rows', 'total', 'lastPage', 'currentPage', 'offset');
}

function dashboardData(PDO $db): array
{
    $stats = query($db, 'SELECT COUNT(*) AS items, (SELECT COUNT(*) FROM categories) AS categories,
        (SELECT COUNT(*) FROM suppliers) AS suppliers, SUM(stock = 0 OR stock <= min_stock) AS attention FROM items')->fetch();
    $today = new DateTimeImmutable('today');
    $start = $today->modify('-6 days');
    $rows = query($db, "SELECT DATE(created_at) AS day, direction, COUNT(*) AS count
        FROM stock_movements WHERE created_at >= ? AND created_at < ?
        GROUP BY DATE(created_at), direction", [$start->format('Y-m-d'), $today->modify('+1 day')->format('Y-m-d')])->fetchAll();
    $chart = [];
    for ($day = $start; $day <= $today; $day = $day->modify('+1 day')) {
        $chart[$day->format('Y-m-d')] = ['in' => 0, 'out' => 0];
    }
    foreach ($rows as $row) {
        $chart[$row['day']][$row['direction']] = (int) $row['count'];
    }
    $low = query($db, 'SELECT * FROM items WHERE stock = 0 OR stock <= min_stock ORDER BY stock, name LIMIT 5')->fetchAll();
    return compact('stats', 'chart', 'low', 'today');
}
