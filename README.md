# GudangKu

Proyek akhir Pemrograman Web 2026, topik Inventory Management.

**SayaAslinyaTigaOrang**<br>
Boy Steven Benaya Aritonang | NRP 5025251154

GudangKu membantu pengelola gudang mencatat barang, mengelompokkan kategori, menyimpan informasi pemasok, serta memantau stok masuk dan keluar. Dasbor merangkum keadaan inventaris serta jumlah transaksi selama tujuh hari terakhir.

[Aplikasi GudangKu](https://gudangku.boysteven.com/) · [Artikel proyek](https://gudangku.boysteven.com/blog/) · [Versi Blogger](docs/blogspot.html) · [Video demo](docs/Demo_GudangKu_5025251154_VoiceOver.mp4)

## Checklist UAS

- [x] [Desain UI Figma](https://www.figma.com/design/sYqSOxhjggtkv6nZiCnc49?node-id=2-65) untuk halaman masuk, dasbor, daftar barang, dan pencatatan mutasi.
- [x] [Desain tabel](#desain-tabel) untuk lima tabel beserta kunci dan relasinya.
- [x] [Arsitektur aplikasi](#arsitektur-aplikasi) dari browser hingga basis data.

## Instalasi dengan XAMPP

1. Jalankan Apache dan MySQL dari XAMPP. Aplikasi memerlukan PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql` dan `mbstring`, serta MySQL 8 atau MariaDB 10.4 ke atas.
2. Salin folder `PWEB-Final-Project` ke `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin/`, pilih **Import**, lalu unggah `database/gudang_rapi.sql`. SQL membuat basis data `gudang_rapi`, tabel, dan data contoh. Jalankan impor satu kali pada basis data baru.
4. Konfigurasi bawaan memakai `127.0.0.1:3306`, pengguna `root`, dan kata sandi kosong. Jika pengaturan MySQL berbeda, salin `app/config.example.php` ke `app/config.local.php`, lalu isi pengaturan yang sesuai.
5. Buka `http://localhost/PWEB-Final-Project/public/`. Jika Apache memakai port lain, sertakan port tersebut.

Alternatif saat MySQL sudah aktif, jalankan perintah berikut dari folder proyek dan buka `http://127.0.0.1:8000/`.

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
```

Bootstrap, ikon, dan tipografi tersedia di paket sehingga aplikasi dapat dipakai tanpa internet setelah instalasi.

## Akun demo lokal

| Isian | Nilai |
| --- | --- |
| Email | `admin@gudangku.test` |
| Kata sandi | `GudangKu26!` |

Akun di atas tersedia setelah impor awal SQL terbaru. Jika GudangKu dijalankan dengan basis data yang sudah ada, masuk dengan akun yang tersimpan di basis data tersebut. Instalasi VPS menggunakan kata sandi admin tersendiri.

Login menggunakan `password_verify()`. Jika parameter hash lama perlu diperbarui, aplikasi menyimpan hash baru dengan `password_hash()` setelah kredensial terverifikasi.

## Penggunaan

1. Masuk untuk melihat dasbor. Klik **Perlu perhatian** untuk membuka daftar barang yang menipis atau habis.
2. Gunakan menu **Kategori** dan **Pemasok** untuk menambah, mencari, memperbarui, atau menghapus data. Data yang masih dipakai oleh barang perlu dilepas dari barang tersebut sebelum dihapus.
3. Buka **Data barang** dan pilih **Tambah barang**. Masukkan SKU unik, nama, kategori, pemasok, satuan, stok minimum, dan lokasi rak. Nama barang di tabel membuka detail. Tombol pensil membuka formulir edit dan tombol tempat sampah membuka konfirmasi hapus.
4. Cari barang menggunakan nama, SKU, atau lokasi. Gunakan filter kategori dan status stok bila diperlukan.
5. Buka **Mutasi stok** dan klik **Catat mutasi**. Pilih barang, jenis masuk atau keluar, jumlah, dan catatan. Barang baru memiliki saldo nol sampai penerimaan pertama dicatat.
6. Ukuran **Habis** berlaku pada saldo nol. **Menipis** berlaku saat stok positif dan berada pada atau di bawah batas minimum. **Aman** berlaku di atas batas minimum.
7. Aplikasi menolak pengeluaran yang melebihi saldo. Untuk mengoreksi transaksi, catat mutasi kebalikan dengan catatan yang menjelaskan koreksi. Barang yang mempunyai riwayat mutasi dilindungi dari penghapusan.
8. Klik **Keluar** untuk mengakhiri sesi.

## Desain tabel

| Tabel | Kolom | Kunci unik | Kunci asing |
| --- | --- | --- | --- |
| `users` | `id`, `name`, `email`, `password_hash` | `email` | Tidak ada |
| `categories` | `id`, `name`, `description` | `name` | Tidak ada |
| `suppliers` | `id`, `name`, `phone`, `email`, `address` | `name` | Tidak ada |
| `items` | `id`, `sku`, `name`, `category_id`, `supplier_id`, `unit`, `stock`, `min_stock`, `location` | `sku` | `category_id` ke `categories.id`, `supplier_id` ke `suppliers.id` |
| `stock_movements` | `id`, `item_id`, `user_id`, `direction`, `quantity`, `stock_after`, `note`, `request_key`, `created_at` | `request_key` | `item_id` ke `items.id`, `user_id` ke `users.id` |

Setiap tabel menggunakan `id` sebagai kunci primer. Satu kategori dan satu pemasok dapat dipakai oleh banyak barang. Satu barang dapat memiliki banyak mutasi, dan satu pengguna dapat mencatat banyak mutasi. MySQL menolak penghapusan data yang masih dirujuk melalui `ON DELETE RESTRICT`. Tipe kolom, batas panjang, dan indeks dapat dilihat di [skema SQL](database/gudang_rapi.sql).

## Arsitektur aplikasi

```text
Browser <-> public/index.php (PHP dan routing) <-> app/inventory.php (logika inventaris)
                        |                                      |
              views/ dan aset publik                   PDO <-> MySQL
```

1. Browser menampilkan HTML, CSS, Bootstrap 5, dan JavaScript. JavaScript memberi umpan balik formulir, membuka navigasi ponsel, dan menampilkan saldo untuk barang yang dipilih.
2. `public/index.php` menerima permintaan dan memilih halaman. `app/bootstrap.php` mengatur sesi, memverifikasi token CSRF, dan menyediakan koneksi PDO. PHP memvalidasi input di server, lalu menampilkan hasil melalui templat pada `views/`.
3. `app/inventory.php` menjalankan pencarian, operasi CRUD, dan pencatatan mutasi menggunakan PDO prepared statements. Untuk mutasi, PHP mengunci baris barang, memeriksa saldo, lalu menyimpan saldo baru dan riwayat dalam satu transaksi MySQL. Kunci unik `request_key` menjaga pengiriman ulang agar hanya tercatat sekali.
