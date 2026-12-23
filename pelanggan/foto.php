<?php
require_once __DIR__ . '/../toko-lib.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit;
}
try {
    $id = olshopAngka($_GET, 'id', 1, 2147483647);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../koneksi.php';
    $foto = olshopQuery($koneksi, 'SELECT mime,isi FROM foto_produk WHERE id_produk=?','i',[$id])[0] ?? null;
    if (!$foto || !in_array($foto['mime'], ['image/jpeg','image/png','image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $foto['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-cache, private');
    header('Content-Length: ' . strlen($foto['isi']));
    echo $foto['isi'];
} catch (Throwable $e) {
    http_response_code(404);
}
