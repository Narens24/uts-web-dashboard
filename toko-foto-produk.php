<?php
// OLSHOP-KELOLA-V1

// OLSHOP-LOGIN-ADMIN
require_once __DIR__ . '/wajib-admin.php';

require_once __DIR__ . '/toko-lib.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Halaman admin foto hanya tersedia di localhost.');
}
session_name('OlshopFotoAdmin');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Strict']);
$idSesiFoto = $_COOKIE[session_name()] ?? '';
if (is_string($idSesiFoto) && preg_match('/\A[A-Za-z0-9,-]{22,256}\z/', $idSesiFoto)) {
    session_id($idSesiFoto);
}
session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
header('Cache-Control: no-store');
$tokenFotoToko = $_SESSION['foto_csrf'] ?? ($_SESSION['foto_csrf'] = bin2hex(random_bytes(32)));
$pesanFotoToko = $_SESSION['foto_berhasil'] ?? '';
unset($_SESSION['foto_berhasil']);
$errFotoToko = '';
$daftarFotoToko = [];
$kelolaFotoDipilih = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT,
    ['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/koneksi.php';
    $koneksi->set_charset('utf8mb4');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $dikirim = $_POST['token'] ?? '';
        if (!is_string($dikirim) || !hash_equals($tokenFotoToko, $dikirim)) {
            throw new OlshopTokoInput('Form kedaluwarsa atau ukuran unggahan terlalu besar. Buka ulang dan coba foto maksimal 2 MB.');
        }
        $idFotoToko = olshopAngka($_POST, 'id', 1, 2147483647);
        if (!olshopQuery($koneksi, 'SELECT id_produk FROM produk WHERE id_produk=?','i',[$idFotoToko])) {
            throw new OlshopTokoInput('Produk tidak ditemukan.');
        }
        $f = $_FILES['foto'] ?? [];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null)
            || !is_uploaded_file($f['tmp_name']) || ($f['size'] ?? 0) < 1 || ($f['size'] ?? 0) > 2097152) {
            throw new OlshopTokoInput('Pilih JPG, PNG, atau WebP dengan ukuran maksimal 2 MB.');
        }
        $ukuran = @getimagesize($f['tmp_name']);
        $mimeDiizinkan = ['image/jpeg','image/png','image/webp'];
        if (!$ukuran || !in_array($ukuran['mime'] ?? '', $mimeDiizinkan, true)
            || $ukuran[0] < 1 || $ukuran[1] < 1 || $ukuran[0] > 4000 || $ukuran[1] > 4000) {
            throw new OlshopTokoInput('File harus JPG, PNG, atau WebP asli, dengan panjang/lebar maksimal 4.000 piksel.');
        }
        $bytes = file_get_contents($f['tmp_name']);
        if ($bytes === false || $bytes === '' || strlen($bytes) > 2097152) {
            throw new OlshopTokoInput('Foto tidak bisa dibaca atau melebihi 2 MB.');
        }
        $mime = $ukuran['mime'];
        $isi = null;
        // Simpan sebagai data biner, bukan file yang bisa dieksekusi di folder web.
        $stmt = $koneksi->prepare('INSERT INTO foto_produk (id_produk,mime,isi) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE mime=VALUES(mime), isi=VALUES(isi)');
        try {
            $stmt->bind_param('isb',$idFotoToko,$mime,$isi);
            $stmt->send_long_data(2,$bytes);
            $stmt->execute();
        } finally { $stmt->close(); }
        $_SESSION['foto_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['foto_berhasil'] = 'Foto tersimpan. Muat ulang katalog pelanggan untuk melihatnya.';
        header('Location: toko-foto-produk.php', true, 303);
        exit;
    }
} catch (OlshopTokoInput $e) {
    $errFotoToko = $e->getMessage();
} catch (Throwable $e) {
    $errFotoToko = 'Foto belum bisa diproses. Pastikan MySQL aktif dan tabel foto_produk sudah dibuat.';
    error_log('Olshop foto: ' . $e->getMessage());
}
try {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $daftarFotoToko = olshopQuery($koneksi, 'SELECT p.id_produk,p.nama_produk,f.id_produk AS ada_foto
            FROM produk AS p LEFT JOIN foto_produk AS f ON f.id_produk=p.id_produk
            ORDER BY p.nama_produk,p.id_produk');
    }
} catch (Throwable $e) {
    $errFotoToko = $errFotoToko ?: 'Daftar produk belum bisa dimuat. Jalankan PASANG-DATABASE.sql di db_adminlte2.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Foto Produk | Admin Olshop</title><link rel="stylesheet" href="toko-admin.css"></head>
<body class="olshop-shop">
<aside class="olshop-side"><a class="olshop-brand" href="index.php"><span>TO</span> Admin Olshop</a>
<nav aria-label="Menu admin"><a href="index.php">Dashboard</a><a href="toko.php">Katalog Admin</a><a href="pelanggan/index.php">Katalog Pelanggan</a></nav></aside>
<main class="olshop-main"><header class="olshop-hero"><p class="olshop-kicker">KATALOG PELANGGAN</p><h1>Foto Produk</h1><p>Unggah foto asli produk. Foto baru akan menggantikan foto sebelumnya.</p></header>
<?php if ($pesanFotoToko): ?><p class="olshop-alert" role="status"><?= olshopH($pesanFotoToko) ?></p><?php endif; ?>
<?php if ($errFotoToko): ?><p class="olshop-alert olshop-error" role="alert"><?= olshopH($errFotoToko) ?></p><?php endif; ?>
<?php if ($daftarFotoToko): ?>
<form class="olshop-form" method="post" enctype="multipart/form-data">
<input type="hidden" name="token" value="<?= olshopH($tokenFotoToko) ?>">
<label>Produk <select name="id" required><option value="">Pilih produk</option>
<?php foreach ($daftarFotoToko as $p): ?><option value="<?= (int)$p['id_produk'] ?>"<?= (int)$p['id_produk'] === $kelolaFotoDipilih ? ' selected' : '' ?>><?= olshopH($p['nama_produk']) ?> · #<?= (int)$p['id_produk'] ?><?= $p['ada_foto'] !== null ? ' (sudah punya foto)' : '' ?></option><?php endforeach; ?>
</select></label>
<label>Foto asli <input type="file" name="foto" required accept="image/jpeg,image/png,image/webp"></label>
<p class="olshop-muted">JPG, PNG, atau WebP · maksimal 2 MB</p>
<button class="olshop-btn olshop-primary">Simpan Foto</button></form>
<?php elseif (!$errFotoToko): ?><p>Belum ada produk. Tambahkan produk dari Katalog Admin dulu.</p><?php endif; ?>
</main></body></html>
