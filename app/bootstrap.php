<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

const APP_NAME = 'GudangKu';
const ROUTES = [
    'dashboard' => 'Dasbor',
    'items' => 'Data barang',
    'categories' => 'Kategori',
    'suppliers' => 'Pemasok',
    'movements' => 'Mutasi stok',
];
const UNITS = ['pcs', 'pak', 'rim', 'kotak', 'rol', 'set'];
const STOCK_LIMIT = 9999999;

function db(): PDO
{
    $config = require __DIR__ . '/config.example.php';
    if (is_file(__DIR__ . '/config.local.php')) {
        $config = array_replace($config, require __DIR__ . '/config.local.php');
    }
    foreach ($config as $name => $value) {
        $config[$name] = getenv('GUDANG_DB_' . strtoupper($name)) !== false
            ? getenv('GUDANG_DB_' . strtoupper($name)) : $value;
    }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['database']);
    $db = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $db->exec("SET time_zone = '+07:00'");
    return $db;
}

function readString(array $input, string $key): string
{
    $value = $input[$key] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
}

function query(PDO $db, string $sql, array $values = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function linkTo(string $page, array $parameters = []): string
{
    return '?' . http_build_query(['page' => $page] + $parameters);
}

function go(string $page, array $parameters = []): never
{
    header('Location: ' . linkTo($page, $parameters), true, 303);
    exit;
}

function startSession(): void
{
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    session_name('gudang_rapi');
    session_set_cookie_params([
        'path' => rtrim($base, '/') . '/',
        'secure' => in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    if (isset($_SESSION['expires']) && $_SESSION['expires'] <= time()) {
        session_regenerate_id(true);
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
    }
}

function csrfInput(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function verifyCsrf(): void
{
    if (!hash_equals($_SESSION['csrf'], readString($_POST, 'csrf'))) {
        http_response_code(403);
        render('error', ['title' => 'Permintaan ditolak', 'message' => 'Muat ulang halaman sebelum mengirim formulir.']);
        exit;
    }
}

function fail404(): never
{
    http_response_code(404);
    render('error', ['title' => 'Halaman tidak ditemukan', 'message' => 'Halaman atau data yang diminta tidak tersedia.']);
    exit;
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $user = $_SESSION['user'] ?? null;
    $notice = $_SESSION['notice'] ?? null;
    unset($_SESSION['notice']);
    require __DIR__ . '/../views/layout.php';
}

function number(int|string|null $value): string
{
    return number_format((int) $value, 0, ',', '.');
}

function dateLabel(string $date, string $format = 'full'): string
{
    $value = new DateTimeImmutable($date);
    $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return match ($format) {
        'weekday' => $days[(int) $value->format('w')],
        'short' => $value->format('j') . ' ' . $months[(int) $value->format('n') - 1],
        default => $value->format('j') . ' ' . $months[(int) $value->format('n') - 1] . ' ' . $value->format('Y'),
    };
}
