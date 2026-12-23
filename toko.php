<?php
// OLSHOP-KELOLA-V1

// OLSHOP-LOGIN-ADMIN
require_once __DIR__ . '/wajib-admin.php';

require_once __DIR__ . '/toko-lib.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Fitur toko ini hanya tersedia di localhost. Jangan publikasikan tanpa autentikasi admin.');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    $namaSesiToko = session_name();
    $idSesiToko = $_COOKIE[$namaSesiToko] ?? '';
    if (is_string($idSesiToko) && preg_match('/\A[A-Za-z0-9,-]{22,256}\z/', $idSesiToko)) {
        session_id($idSesiToko);
    }
    session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1]);
}
header('Cache-Control: no-store');
if (!isset($_SESSION['olshop_form_token'])) {
    $_SESSION['olshop_form_token'] = bin2hex(random_bytes(32));
}
$tokenToko = $_SESSION['olshop_form_token'];
$viewToko = $_GET['view'] ?? 'katalog';
if (!is_string($viewToko) || !in_array($viewToko, ['katalog','tambah','edit','pesan','profil','kategori'], true)) {
    http_response_code(404);
    exit('Halaman toko tidak ditemukan.');
}
$judulToko = [
    'katalog'=>'Katalog Produk', 'tambah'=>'Tambah Produk', 'edit'=>'Edit Produk',
    'pesan'=>'Buat Pesanan', 'profil'=>'Profil Pengguna', 'kategori'=>'Kategori Produk',
][$viewToko];
$flashToko = $_SESSION['olshop_flash'] ?? '';
unset($_SESSION['olshop_flash']);
$errorToko = '';
$siapToko = false;
$listToko = $kategoriToko = $penggunaToko = [];
$produkToko = $profilToko = null;
$pageToko = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$moreToko = false;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/koneksi.php';
    if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
        throw new RuntimeException('Koneksi MySQL tidak tersedia.');
    }
    $koneksi->set_charset('utf8mb4');
    $siapToko = true;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $dikirim = $_POST['token'] ?? '';
        try {
            if (!is_string($dikirim) || !hash_equals($tokenToko, $dikirim)) {
                throw new OlshopTokoInput('Form ini sudah tidak berlaku. Buka ulang halaman, lalu coba lagi.');
            }
            switch ($viewToko) {
                case 'tambah':
                case 'edit':
                    if ($viewToko === 'edit' && olshopAngka($_GET, 'id', 1, 2147483647) !==
                        olshopAngka($_POST, 'id', 1, 2147483647)) {
                        throw new OlshopTokoInput('ID produk tidak cocok.');
                    }
                    $pesanToko = olshopSimpanProduk($koneksi, $_POST, $viewToko === 'edit');
                    break;
                case 'pesan':
                    if (olshopAngka($_GET, 'id', 1, 2147483647) !==
                        olshopAngka($_POST, 'id', 1, 2147483647)) {
                        throw new OlshopTokoInput('ID produk tidak cocok.');
                    }
                    $pesanToko = olshopBuatPesanan($koneksi, $_POST);
                    break;
                case 'kategori':
                    $namaToko = olshopTeks($_POST, 'nama', 100);
                    olshopQuery($koneksi, 'INSERT INTO kategori (nama_kategori) VALUES (?)', 's', [$namaToko]);
                    $pesanToko = 'Kategori berhasil ditambahkan.';
                    break;
                default:
                    throw new OlshopTokoInput('Halaman ini tidak menerima perubahan.');
            }
            $_SESSION['olshop_form_token'] = bin2hex(random_bytes(32));
            $_SESSION['olshop_flash'] = $pesanToko;
            header('Location: toko.php' . ($viewToko === 'kategori' ? '?view=kategori' : ''), true, 303);
            exit;
        } catch (OlshopTokoInput $e) {
            http_response_code(422);
            $errorToko = $e->getMessage();
        }
    }
    if ($viewToko === 'katalog') {
        $listToko = olshopProduk($koneksi, 25, ($pageToko - 1) * 24);
        $moreToko = count($listToko) > 24 && $pageToko < 1000000;
        $listToko = array_slice($listToko, 0, 24);
    }
    if (in_array($viewToko, ['tambah','edit','kategori'], true)) {
        $kategoriToko = olshopQuery($koneksi, 'SELECT id_kategori,nama_kategori FROM kategori ORDER BY nama_kategori');
    }
    if (in_array($viewToko, ['edit','pesan'], true)) {
        $idToko = olshopAngka($_GET, 'id', 1, 2147483647);
        $produkToko = olshopQuery($koneksi, 'SELECT id_produk,id_kategori,nama_produk,harga,stok
            FROM produk WHERE id_produk=?', 'i', [$idToko])[0] ?? null;
        if ($viewToko === 'pesan' && $produkToko &&
            olshopQuery($koneksi, 'SELECT id_produk FROM arsip_produk WHERE id_produk=?', 'i', [$idToko])) {
            $produkToko = null;
        }
        if (!$produkToko) {
            http_response_code(404);
            $errorToko = 'Produk tidak ditemukan.';
        }
    }
    if (in_array($viewToko, ['pesan','profil'], true)) {
        $penggunaToko = olshopQuery($koneksi, 'SELECT id,nama FROM `user` ORDER BY nama,id');
    }
    if ($viewToko === 'profil' && isset($_GET['id'])) {
        $idToko = olshopAngka($_GET, 'id', 1, 2147483647);
        $profilToko = olshopQuery($koneksi, 'SELECT u.id,u.nama,
            (SELECT COUNT(*) FROM pesanan AS p WHERE p.id_user=u.id) AS jumlah
            FROM `user` AS u WHERE u.id=?', 'i', [$idToko])[0] ?? null;
        if (!$profilToko) {
            http_response_code(404);
            $errorToko = 'Profil pengguna tidak ditemukan.';
        }
    }
} catch (OlshopTokoInput $e) {
    http_response_code(422);
    $errorToko = $e->getMessage();
} catch (Throwable $e) {
    http_response_code(500);
    $siapToko = false;
    $errorToko = 'Toko tidak bisa memproses permintaan. Cek MySQL dan struktur tabel; rincian tersedia di log PHP.';
    error_log('Olshop: ' . $e->getMessage());
}
if ($siapToko && $_SERVER['REQUEST_METHOD'] === 'GET' && $errorToko === '' && is_file(__DIR__ . '/aktivitas.php')) {
    try {
        require_once __DIR__ . '/aktivitas.php';
    } catch (Throwable $e) {
        error_log('Olshop: logger aktivitas tidak berhasil.');
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= olshopH($judulToko) ?> | Toko Admin</title>
<link rel="stylesheet" href="toko-admin.css">
</head>
<body class="olshop-shop">
<aside class="olshop-side">
  <a class="olshop-brand" href="toko.php"><span>TO</span> Toko Admin</a>
  <nav aria-label="Navigasi toko">
    <a href="index.php">Dashboard</a>
    <a href="toko.php">Katalog Produk</a>

    <a href="toko.php?view=kategori">Kategori</a>
    <a href="pesanan.php">Daftar Pesanan</a>
    <a href="toko.php?view=profil">Profil Pengguna</a>
  </nav>
</aside>
<main class="olshop-main">
  <div class="olshop-top"><span>ADMIN OLSHOP · LOCALHOST</span><a class="olshop-btn" href="toko.php?view=profil">Profil Pengguna</a></div>
  <header class="olshop-hero">
    <p class="olshop-kicker">RUANG KERJA TOKO</p>
    <h1><?= olshopH($judulToko) ?></h1>
    <p><?= $viewToko === 'katalog' ? 'Kelola barang, cek harga dan stok, lalu catat pesanan dari satu tempat.' : 'Terhubung ke data toko yang sama dengan dashboard.' ?></p>
    <?php if ($viewToko === 'katalog'): ?><a class="olshop-btn olshop-primary" href="toko.php?view=tambah">+ Tambah Produk</a><?php endif; ?>
  </header>
  <?php if ($flashToko !== ''): ?><p class="olshop-alert" role="status"><?= olshopH($flashToko) ?></p><?php endif; ?>
  <?php if ($errorToko !== ''): ?><p class="olshop-alert olshop-error" role="alert"><?= olshopH($errorToko) ?></p><?php endif; ?>
  <?php if ($siapToko): ?>
    <?php if ($viewToko === 'katalog'): ?>
      <div class="olshop-grid">
        <?php foreach ($listToko as $kartuToko): require __DIR__ . '/toko-card.php'; endforeach; ?>
      </div>
      <?php if (!$listToko): ?><p>Belum ada produk di halaman ini.</p><?php endif; ?>
      <div class="olshop-actions">
        <?php if ($pageToko > 1): ?><a class="olshop-btn" href="?p=<?= $pageToko-1 ?>">Sebelumnya</a><?php endif; ?>
        <?php if ($moreToko): ?><a class="olshop-btn" href="?p=<?= $pageToko+1 ?>">Berikutnya</a><?php endif; ?>
      </div>
    <?php elseif ($viewToko === 'tambah' || ($viewToko === 'edit' && $produkToko)): ?>
      <?php if (!$kategoriToko): ?>
        <p>Tambahkan <a href="?view=kategori">kategori</a> dulu, lalu kembali ke form produk.</p>
      <?php else: ?>
        <form class="olshop-form" method="post">
          <input type="hidden" name="token" value="<?= olshopH($tokenToko) ?>">
          <?php if ($produkToko): ?>
            <input type="hidden" name="id" value="<?= (int)$produkToko['id_produk'] ?>">
            <input type="hidden" name="stok_awal" value="<?= (int)$produkToko['stok'] ?>">
          <?php endif; ?>
          <label>Nama produk <input name="nama" required maxlength="150" value="<?= olshopH($produkToko['nama_produk'] ?? '') ?>"></label>
          <label>Kategori
            <select name="kategori" required><option value="">Pilih kategori</option>
            <?php foreach ($kategoriToko as $k): ?>
              <option value="<?= (int)$k['id_kategori'] ?>"<?= (int)($produkToko['id_kategori'] ?? 0) === (int)$k['id_kategori'] ? ' selected' : '' ?>><?= olshopH($k['nama_kategori']) ?></option>
            <?php endforeach; ?></select>
          </label>
          <label>Harga (rupiah) <input type="number" name="harga" required min="0" max="2147483647" value="<?= olshopH($produkToko['harga'] ?? '') ?>"></label>
          <label>Stok <input type="number" name="stok" required min="0" max="2147483647" value="<?= olshopH($produkToko['stok'] ?? '') ?>"></label>
          <div class="olshop-actions"><button class="olshop-btn olshop-primary">Simpan Produk</button><a class="olshop-btn" href="toko.php">Batal</a></div>
        </form>
      <?php endif; ?>
    <?php elseif ($viewToko === 'pesan' && $produkToko): ?>
      <div class="olshop-form">
        <h2><?= olshopH($produkToko['nama_produk']) ?></h2>
        <p><?= olshopH(olshopRp($produkToko['harga'])) ?> per barang · Stok <?= (int)$produkToko['stok'] ?></p>
        <?php if ((int)$produkToko['stok'] < 1): ?>
          <p>Produk ini sedang habis.</p>
        <?php elseif (!$penggunaToko): ?>
          <p>Belum ada pengguna terdaftar di tabel user.</p>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="token" value="<?= olshopH($tokenToko) ?>">
            <input type="hidden" name="id" value="<?= (int)$produkToko['id_produk'] ?>">
            <input type="hidden" name="harga_form" value="<?= (int)$produkToko['harga'] ?>">
            <label>Pesanan atas nama
              <select name="pembeli" required><option value="">Pilih pengguna</option>
              <?php foreach ($penggunaToko as $u): ?><option value="<?= (int)$u['id'] ?>"><?= olshopH($u['nama']) ?> (#<?= (int)$u['id'] ?>)</option><?php endforeach; ?>
              </select>
            </label>
            <label>Jumlah beli <input name="jumlah" type="number" min="1" max="<?= (int)$produkToko['stok'] ?>" value="1" required></label>
            <p class="olshop-muted">Pesanan langsung tersimpan dan mengurangi stok. Tidak ada pembayaran online.</p>
            <div class="olshop-actions"><button class="olshop-btn olshop-primary">Simpan Pesanan</button><a class="olshop-btn" href="toko.php">Batal</a></div>
          </form>
        <?php endif; ?>
      </div>
    <?php elseif ($viewToko === 'profil'): ?>
      <form method="get" class="olshop-form">
        <input type="hidden" name="view" value="profil">
        <label>Pilih pengguna terdaftar
          <select name="id" required><option value="">Pilih pengguna</option>
          <?php foreach ($penggunaToko as $u): ?><option value="<?= (int)$u['id'] ?>"<?= (int)($profilToko['id'] ?? 0) === (int)$u['id'] ? ' selected' : '' ?>><?= olshopH($u['nama']) ?> (#<?= (int)$u['id'] ?>)</option><?php endforeach; ?>
          </select>
        </label>
        <button class="olshop-btn olshop-primary">Lihat Profil</button>
        <p class="olshop-muted">Ini tampilan admin untuk melihat profil, bukan login sebagai pengguna.</p>
      </form>
      <?php if ($profilToko): ?>
        <section class="olshop-form"><h2><?= olshopH($profilToko['nama']) ?></h2><p>ID pengguna: <?= (int)$profilToko['id'] ?> · Total pesanan: <?= (int)$profilToko['jumlah'] ?></p></section>
      <?php endif; ?>
    <?php elseif ($viewToko === 'kategori'): ?>
      <form method="post" class="olshop-form">
        <input type="hidden" name="token" value="<?= olshopH($tokenToko) ?>">
        <label>Nama kategori baru <input name="nama" required maxlength="100"></label>
        <button class="olshop-btn olshop-primary">Tambah Kategori</button>
        <h2>Kategori saat ini</h2>
        <ul><?php foreach ($kategoriToko as $k): ?><li><?= olshopH($k['nama_kategori']) ?></li><?php endforeach; ?></ul>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</main>
</body></html>
