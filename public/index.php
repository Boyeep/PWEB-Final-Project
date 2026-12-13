<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/inventory.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
startSession();

$user = $_SESSION['user'] ?? null;
$page = readString($_GET, 'page') ?: ($user ? 'dashboard' : 'login');
$post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$mode = readString($_GET, 'mode');

try {
    if ($post) {
        verifyCsrf();
    }
    if ($page === 'logout' && $post && $user) {
        session_regenerate_id(true);
        $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'notice' => 'Anda telah keluar.'];
        go('login');
    }
    if ($page === 'login') {
        if ($user) {
            go('dashboard');
        }
        $email = '';
        $error = '';
        if ($post) {
            $email = mb_substr(readString($_POST, 'email'), 0, 150);
            $password = $_POST['password'] ?? null;
            $attempts = array_values(array_filter($_SESSION['attempts'] ?? [], fn (int $time) => $time > time() - 300));
            if (count($attempts) >= 8) {
                $error = 'Terlalu banyak percobaan. Tunggu lima menit lalu coba kembali.';
                http_response_code(429);
            } else {
                $account = false;
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $db = db();
                    $account = query($db, 'SELECT id, name, email, password_hash FROM users WHERE email = ?', [$email])->fetch();
                }
                $hash = $account['password_hash'] ?? '$2y$10$bsaEw2yh.SKD.xpWst/Sveaf6zkoXNf8BWDr.kHNqFUSkYGKn98k6';
                $valid = is_string($password) && strlen($password) <= 256 && password_verify($password, $hash);
                if ($account && $valid) {
                    if (strlen($password) <= 72 && !str_contains($password, "\0") && password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                        query($db, 'UPDATE users SET password_hash = ? WHERE id = ? AND BINARY password_hash = ?', [
                            password_hash($password, PASSWORD_DEFAULT), $account['id'], $hash,
                        ]);
                    }
                    session_regenerate_id(true);
                    unset($account['password_hash']);
                    $_SESSION = ['csrf' => bin2hex(random_bytes(32)), 'user' => $account, 'expires' => time() + 28800];
                    go('dashboard');
                }
                $attempts[] = time();
                $_SESSION['attempts'] = $attempts;
                $error = 'Email atau kata sandi tidak sesuai.';
                http_response_code(422);
            }
        }
        render('login', compact('email', 'error') + ['title' => 'Masuk']);
        exit;
    }
    if (!$user) {
        go('login');
    }
    if (!array_key_exists($page, ROUTES)) {
        fail404();
    }
    $db = db();
    if ($page === 'dashboard' && !$post && $mode === '') {
        render('dashboard', dashboardData($db) + ['page' => $page, 'title' => ROUTES[$page]]);
        exit;
    }
    if ($page === 'dashboard') {
        fail404();
    }

    $labels = ['items' => 'barang', 'categories' => 'kategori', 'suppliers' => 'pemasok', 'movements' => 'mutasi'];
    $label = $labels[$page];
    $action = compact('page', 'label');
    $id = filter_var(readString($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]) ?: 0;

    if (!$post && $mode === '') {
        $statuses = match ($page) {
            'items' => ['attention' => 'Perlu perhatian', 'safe' => 'Aman', 'low' => 'Menipis', 'empty' => 'Habis'],
            'movements' => ['in' => 'Stok masuk', 'out' => 'Stok keluar'],
            default => [],
        };
        $filters = [
            'q' => mb_substr(readString($_GET, 'q'), 0, 100),
            'category' => $page === 'items' ? max(0, (int) readString($_GET, 'category')) : 0,
            'status' => array_key_exists(readString($_GET, 'status'), $statuses) ? readString($_GET, 'status') : '',
        ];
        $categories = $page === 'items' ? masters($db)['categories'] : [];
        $results = searchRecords($db, $page, $filters, (int) readString($_GET, 'p'));
        render('list', $action + $results + compact('filters', 'statuses', 'categories') + ['title' => ROUTES[$page]]);
        exit;
    }

    if ($mode === 'details' && $page === 'items' && !$post && $id) {
        $record = findRecord($db, $page, $id);
        $history = query($db, 'SELECT m.*, u.name AS operator FROM stock_movements m
            JOIN users u ON u.id = m.user_id WHERE m.item_id = ? ORDER BY m.created_at DESC, m.id DESC LIMIT 8', [$id])->fetchAll();
        render('detail', $action + compact('record', 'history') + ['title' => $record['name']]);
        exit;
    }
    if ($mode === 'delete' && $page !== 'movements' && $id) {
        $record = findRecord($db, $page, $id);
        $error = '';
        if ($post) {
            try {
                if (!query($db, "DELETE FROM $page WHERE id = ?", [$id])->rowCount()) {
                    fail404();
                }
                $_SESSION['notice'] = ucfirst($label) . ' berhasil dihapus.';
                go($page);
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
                    throw $exception;
                }
                $error = $page === 'items' ? 'Barang memiliki riwayat mutasi sehingga tidak dapat dihapus.'
                    : ucfirst($label) . ' masih dipakai oleh data barang.';
                http_response_code(409);
            }
        }
        render('delete', $action + compact('record', 'error') + ['title' => 'Hapus ' . $label]);
        exit;
    }

    if ($mode === 'new' || ($mode === 'edit' && $page !== 'movements' && $id)) {
        $id = $mode === 'edit' ? $id : 0;
        $record = $id ? findRecord($db, $page, $id) : [];
        $fields = fieldsFor($page);
        $choices = recordChoices($db, $page);
        $values = $record;
        if ($page === 'items' && !$id) {
            $values['min_stock'] = '5';
        }
        $errors = [];
        $requestKey = $post ? readString($_POST, 'request_key') : bin2hex(random_bytes(16));
        if ($post) {
            [$values, $errors] = validateRecord($fields, $choices);
            if ($page === 'movements' && !preg_match('/\A[a-f0-9]{32}\z/D', $requestKey)) {
                $errors['_form'] = 'Muat ulang halaman untuk membuka formulir mutasi baru.';
            }
            if (!$errors) {
                try {
                    if ($page === 'movements') {
                        recordMovement($db, $values, (int) $user['id'], $requestKey);
                    } else {
                        saveRecord($db, $page, $values, $id);
                    }
                    $_SESSION['notice'] = ucfirst($label) . ($id ? ' berhasil diperbarui.' : ' berhasil ditambahkan.');
                    go($page);
                } catch (DomainException $exception) {
                    $errors['_form'] = $exception->getMessage();
                } catch (PDOException $exception) {
                    $code = (int) ($exception->errorInfo[1] ?? 0);
                    if ($code === 1062) {
                        $field = $page === 'items' ? 'sku' : 'name';
                        $errors[$page === 'movements' ? '_form' : $field] = match ($page) {
                            'items' => 'Kode SKU sudah digunakan.',
                            'movements' => 'Formulir sudah dipakai. Buka kembali formulir mutasi.',
                            default => 'Nama sudah digunakan.',
                        };
                    } elseif ($code === 1452) {
                        $errors['_form'] = 'Data yang dipilih sudah berubah. Pilih kembali data yang tersedia.';
                    } else {
                        throw $exception;
                    }
                }
            }
            http_response_code(422);
        }
        $title = $page === 'movements' ? 'Catat mutasi' : ($id ? 'Edit ' : 'Tambah ') . $label;
        render('form', $action + compact('title', 'mode', 'id', 'fields', 'choices', 'values', 'errors', 'requestKey'));
        exit;
    }
    fail404();
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    render('error', ['title' => 'Basis data belum tersedia', 'message' => 'Periksa koneksi MySQL dan pengaturan instalasi, lalu coba kembali.']);
}
