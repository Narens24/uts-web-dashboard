<?php
require_once __DIR__ . '/akses-admin.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Dashboard admin ini hanya untuk localhost.');
}
try {
    $olshopAdminAktif = olshopAdminBaca();
    if ($olshopAdminAktif !== null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/koneksi.php';
        $cekAdminOlshop = olshopQuery($koneksi, 'SELECT id_admin FROM akun_admin_olshop
            WHERE id_admin=? AND aktif=1', 'i', [$olshopAdminAktif['id']]);
        if (!$cekAdminOlshop) $olshopAdminAktif = null;
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit('Akses admin tidak bisa diperiksa. Pastikan MySQL aktif dan tabel akun_admin_olshop sudah terpasang.');
}
if ($olshopAdminAktif === null) {
    header('Cache-Control: no-store');
    header('Location: pelanggan/masuk.php?peran=admin', true, 303);
    exit;
}
header('Cache-Control: no-store');
