CREATE DATABASE IF NOT EXISTS gudang_rapi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gudang_rapi;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(70) NOT NULL UNIQUE,
    description VARCHAR(200) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(24) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL DEFAULT '',
    address VARCHAR(200) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    unit ENUM('pcs', 'pak', 'rim', 'kotak', 'rol', 'set') NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    min_stock INT UNSIGNED NOT NULL,
    location VARCHAR(40) NOT NULL,
    CONSTRAINT items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CONSTRAINT items_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    direction ENUM('in', 'out') NOT NULL,
    quantity INT UNSIGNED NOT NULL CHECK (quantity > 0),
    stock_after INT UNSIGNED NOT NULL,
    note VARCHAR(200) NOT NULL,
    request_key CHAR(32) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX movements_date (created_at, direction),
    CONSTRAINT movements_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE RESTRICT,
    CONSTRAINT movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (id, name, email, password_hash) VALUES
(1, 'Admin Gudang', 'admin@gudangku.test', '$2y$10$Qv7CtGjq77th0/fE879Q5.7ylFo6KcvzbsNdtg0zVehFXb.sFW..O');

INSERT INTO categories (id, name, description) VALUES
(1, 'Alat Tulis', 'Perlengkapan tulis dan administrasi harian'),
(2, 'Kertas & Arsip', 'Kertas cetak serta perlengkapan penyimpanan dokumen'),
(3, 'Pengemasan', 'Bahan untuk pengemasan dan pengiriman barang'),
(4, 'Perlengkapan IT', 'Aksesori komputer dan periferal kantor');

INSERT INTO suppliers (id, name, phone, email, address) VALUES
(1, 'CV Sinar Kertas', '0315550101', 'pesanan@sinarkertas.example', 'Surabaya'),
(2, 'Prima Stationery', '0315550102', 'halo@primastationery.example', 'Sidoarjo'),
(3, 'PT Kemasan Sentosa', '0315550103', 'order@kemasansentosa.example', 'Gresik'),
(4, 'Nusa Digital', '0315550104', 'sales@nusadigital.example', 'Surabaya');

INSERT INTO items (id, sku, name, category_id, supplier_id, unit, min_stock, location) VALUES
(1, 'KRT-001', 'Kertas A4 80 gsm', 2, 1, 'rim', 20, 'A-01'),
(2, 'ATK-001', 'Pulpen Gel 0,5 mm', 1, 2, 'kotak', 10, 'B-01'),
(3, 'PKM-001', 'Kardus Pengiriman M', 3, 3, 'pcs', 15, 'C-01'),
(4, 'IT-001', 'Kabel HDMI 2 m', 4, 4, 'pcs', 5, 'D-01'),
(5, 'KRT-002', 'Map Arsip Folio', 2, 1, 'pak', 10, 'A-02'),
(6, 'ATK-002', 'Spidol Papan Tulis', 1, 2, 'kotak', 8, 'B-02'),
(7, 'PKM-002', 'Lakban Bening 48 mm', 3, 3, 'rol', 10, 'C-02'),
(8, 'IT-002', 'Mouse Nirkabel', 4, 4, 'pcs', 6, 'D-02'),
(9, 'KRT-003', 'Buku Nota A6', 2, 1, 'pak', 6, 'A-03'),
(10, 'ATK-003', 'Klip Binder 25 mm', 1, 2, 'kotak', 5, 'B-03'),
(11, 'PKM-003', 'Amplop Kraft A4', 3, 3, 'pak', 10, 'C-03'),
(12, 'IT-003', 'Adaptor USB-C', 4, 4, 'pcs', 5, 'D-03');

INSERT INTO stock_movements (item_id, user_id, direction, quantity, stock_after, note, request_key, created_at) VALUES
(1, 1, 'in', 80, 80, 'Stok awal', MD5('awal-1'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:00:00')),
(2, 1, 'in', 34, 34, 'Stok awal', MD5('awal-2'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:02:00')),
(3, 1, 'in', 21, 21, 'Stok awal', MD5('awal-3'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:04:00')),
(4, 1, 'in', 18, 18, 'Stok awal', MD5('awal-4'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:06:00')),
(5, 1, 'in', 23, 23, 'Stok awal', MD5('awal-5'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:08:00')),
(6, 1, 'in', 17, 17, 'Stok awal', MD5('awal-6'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:10:00')),
(7, 1, 'in', 28, 28, 'Stok awal', MD5('awal-7'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:12:00')),
(8, 1, 'in', 14, 14, 'Stok awal', MD5('awal-8'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:14:00')),
(9, 1, 'in', 20, 20, 'Stok awal', MD5('awal-9'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:16:00')),
(10, 1, 'in', 15, 15, 'Stok awal', MD5('awal-10'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:18:00')),
(11, 1, 'in', 20, 20, 'Stok awal', MD5('awal-11'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:20:00')),
(12, 1, 'in', 12, 12, 'Stok awal', MD5('awal-12'), TIMESTAMP(CURRENT_DATE - INTERVAL 10 DAY, '08:22:00')),
(4, 1, 'in', 8, 26, 'Pasokan dari Nusa Digital', MD5('seed-1'), TIMESTAMP(CURRENT_DATE - INTERVAL 6 DAY, '09:20:00')),
(6, 1, 'out', 13, 4, 'Distribusi ke ruang rapat', MD5('seed-2'), TIMESTAMP(CURRENT_DATE - INTERVAL 5 DAY, '10:45:00')),
(3, 1, 'in', 25, 46, 'Pasokan terjadwal dari pemasok', MD5('seed-3'), TIMESTAMP(CURRENT_DATE - INTERVAL 4 DAY, '09:05:00')),
(3, 1, 'out', 40, 6, 'Pengemasan dan pengiriman mingguan', MD5('seed-4'), TIMESTAMP(CURRENT_DATE - INTERVAL 3 DAY, '13:15:00')),
(7, 1, 'in', 18, 46, 'Pengadaan bahan pengemasan', MD5('seed-5'), TIMESTAMP(CURRENT_DATE - INTERVAL 3 DAY, '15:10:00')),
(12, 1, 'out', 12, 0, 'Distribusi ke tim teknis', MD5('seed-6'), TIMESTAMP(CURRENT_DATE - INTERVAL 2 DAY, '10:15:00')),
(2, 1, 'out', 9, 25, 'Permintaan bagian administrasi', MD5('seed-7'), TIMESTAMP(CURRENT_DATE - INTERVAL 1 DAY, '11:40:00')),
(1, 1, 'in', 35, 115, 'Penerimaan barang dari pemasok', MD5('seed-8'), TIMESTAMP(CURRENT_DATE, '00:00:00'));

UPDATE items i
JOIN (SELECT item_id, SUM(IF(direction = 'in', quantity, -CAST(quantity AS SIGNED))) AS balance
      FROM stock_movements GROUP BY item_id) m ON m.item_id = i.id
SET i.stock = m.balance;
