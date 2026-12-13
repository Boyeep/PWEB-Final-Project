<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Proyek UAS Pemrograman Web tentang inventaris barang, kategori, pemasok, dan mutasi stok dengan PHP dan MySQL.">
    <title>Membangun GudangKu untuk UAS Pemrograman Web</title>
    <link rel="stylesheet" href="/assets/blog/article.css">
    <link rel="stylesheet" href="/assets/blog/layout.css">
</head>
<body>
<main>
    <?php require dirname(__DIR__, 2) . '/views/article.html'; ?>
</main>
</body>
</html>
