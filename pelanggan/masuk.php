<?php
require_once __DIR__ . '/../akses-admin.php';
require_once __DIR__ . '/akun.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Form masuk ini masih untuk localhost.');
}
ini_set('session.use_strict_mode', '1');
session_name('OlshopPelanggan');
$pathPelanggan = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pelanggan/masuk.php')), '/') . '/';
session_set_cookie_params([
    'path'=>$pathPelanggan, 'httponly'=>true, 'samesite'=>'Strict',
    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Cache-Control: no-store');
$token = $_SESSION['pelanggan_csrf'] ?? ($_SESSION['pelanggan_csrf'] = bin2hex(random_bytes(32)));
$idProduk = filter_input(INPUT_GET,'produk',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
$peran = ($_GET['peran'] ?? '') === 'admin' ? 'admin' : 'pelanggan';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kiriman = $_POST['peran'] ?? '';
    if (in_array($kiriman,['admin','pelanggan'],true)) $peran = $kiriman;
    try {
        $cek = $_POST['token'] ?? '';
        if (!is_string($cek) || !hash_equals($token,$cek)) {
            throw new OlshopTokoInput('Form sudah tidak berlaku. Muat ulang lalu coba lagi.');
        }
        if (!in_array($kiriman,['admin','pelanggan'],true)) {
            throw new OlshopTokoInput('Pilih jenis akun terlebih dahulu.');
        }
        $t0 = time();
        $percobaan = $_SESSION['login_percobaan'] ?? ['sejak'=>$t0,'jumlah'=>0];
        if ($t0 - $percobaan['sejak'] >= 60) $percobaan = ['sejak'=>$t0,'jumlah'=>0];
        if ($percobaan['jumlah'] >= 6) throw new OlshopTokoInput('Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.');
        $percobaan['jumlah']++;
        $_SESSION['login_percobaan'] = $percobaan;
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/../koneksi.php';
        $koneksi->set_charset('utf8mb4');
        $identitas = $_POST['identitas'] ?? '';
        $kataSandi = $_POST['password'] ?? '';
        if ($peran === 'admin') {
            $id = olshopAdminValidasi($koneksi, $identitas, $kataSandi);
            unset($_SESSION['login_percobaan']);
            session_write_close();
            olshopAdminBuka($id);
            header('Location: ../index.php', true, 303);
            exit;
        }
        $id = pelangganMasuk($koneksi, ['email'=>$identitas, 'password'=>$kataSandi]);
        pelangganBukaSesi($id);
        header('Location: index.php' . ($idProduk ? '?halaman=pesan&produk=' . $idProduk : '?halaman=riwayat'), true, 303);
        exit;
    } catch (OlshopTokoInput $e) {
        http_response_code(422);
        $error = $e->getMessage();
    } catch (Throwable $e) {
        http_response_code(503);
        $error = 'Login belum bisa diproses. Pastikan MySQL aktif dan tabel login sudah dibuat.';
        error_log('Olshop login: ' . $e->getMessage());
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk | Olshop</title><link rel="stylesheet" href="pelanggan.css"></head>
<body><header class="top"><div class="wrap top-inner"><a class="brand" href="index.php"><span aria-hidden="true">O</span> Olshop</a>
<nav aria-label="Menu"><a href="index.php">Katalog</a></nav></div></header>
<main class="wrap"><header class="hero"><p class="kicker">AKUN TOKO</p><h1>Masuk ke Olshop</h1><p>Satu halaman masuk untuk Admin Toko dan Pelanggan.</p></header>
<?php if ($error): ?><p class="notice danger" role="alert"><?= olshopH($error) ?></p><?php endif; ?>
<form class="form" method="post">
<input type="hidden" name="token" value="<?= olshopH($token) ?>">
<label>Masuk sebagai <select name="peran" required style="display:block;width:100%;padding:10px;border:1px solid #a4b8ad;border-radius:8px;font:inherit">
<option value="pelanggan"<?= $peran === 'pelanggan' ? ' selected' : '' ?>>Pelanggan</option>
<option value="admin"<?= $peran === 'admin' ? ' selected' : '' ?>>Admin Toko</option></select></label>
<label>Username admin atau email pelanggan <input name="identitas" autocomplete="username" maxlength="100" required></label>
<label>Kata sandi <input type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
<button class="btn">Masuk</button>
<p>Belum punya akun pelanggan? <a href="index.php?halaman=daftar<?= $idProduk ? '&amp;produk='.$idProduk : '' ?>">Daftar pelanggan</a>.</p>
</form></main></body></html>
