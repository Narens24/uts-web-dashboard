<?php
// OLSHOP-STATUS-V1
// OLSHOP-KELOLA-V1

require_once __DIR__ . '/../toko-lib.php';
require_once __DIR__ . '/akun.php';
require_once __DIR__ . '/../status-pesanan.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Toko pelanggan ini masih untuk localhost.');
}
ini_set('session.use_strict_mode', '1');
session_name('OlshopPelanggan');
$pathPelanggan = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/pelanggan/index.php')), '/') . '/';
session_set_cookie_params([
    'path'=>$pathPelanggan, 'httponly'=>true, 'samesite'=>'Strict',
    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$tokenPelanggan = $_SESSION['pelanggan_csrf'] ?? ($_SESSION['pelanggan_csrf'] = bin2hex(random_bytes(32)));
$halamanPelanggan = $_GET['halaman'] ?? 'katalog';
if (!is_string($halamanPelanggan) || !in_array($halamanPelanggan, ['katalog','masuk','daftar','pesan','riwayat'], true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}
$jumlahHalaman = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]) ?: 1;
$idLanjut = filter_input(INPUT_GET, 'produk', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
// OLSHOP-LOGIN-PELANGGAN
if ($halamanPelanggan === 'masuk') {
    header('Location: masuk.php' . ($idLanjut ? '?produk=' . $idLanjut : ''), true, 303);
    exit;
}
$telusur = isset($_GET['q']) && is_string($_GET['q']) && strlen($_GET['q']) <= 180
    && preg_match('//u', $_GET['q']) ? trim($_GET['q']) : '';
$akunPelanggan = $produkPesan = $ringkasPelanggan = null;
$daftarPelanggan = [];
$punyaLanjut = false;
$siapPelanggan = true;
$errorPelanggan = '';
$flashPelanggan = $_SESSION['pelanggan_flash'] ?? '';
unset($_SESSION['pelanggan_flash']);
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../koneksi.php';
    $koneksi->set_charset('utf8mb4');
    if (isset($_SESSION['pelanggan_id'])) {
        $akunPelanggan = pelangganAkun($koneksi, (int)$_SESSION['pelanggan_id']);
        if (!$akunPelanggan) {
            unset($_SESSION['pelanggan_id']);
        }
    }
    if (!$akunPelanggan && in_array($halamanPelanggan, ['pesan','riwayat'], true)) {
        header('Location: ' . pelangganTautanMasuk($idLanjut), true, 303);
        exit;
    }
    if ($akunPelanggan && in_array($halamanPelanggan, ['daftar','masuk'], true)) {
        header('Location: index.php?halaman=riwayat', true, 303);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            $dikirim = $_POST['token'] ?? '';
            if (!is_string($dikirim) || !hash_equals($tokenPelanggan, $dikirim)) {
                throw new OlshopTokoInput('Form sudah tidak berlaku. Muat ulang halaman dan coba lagi.');
            }
            $tindakan = $_POST['tindakan'] ?? '';
            if ($tindakan === 'keluar' && $akunPelanggan) {
                $_SESSION = [];
                session_regenerate_id(true);
                header('Location: index.php', true, 303);
                exit;
            }
            if (!$akunPelanggan && in_array($halamanPelanggan,['masuk','daftar'],true)) {
                $id = $halamanPelanggan === 'daftar'
                    ? pelangganDaftar($koneksi,$_POST) : pelangganMasuk($koneksi,$_POST);
                pelangganBukaSesi($id);
                header('Location: index.php' . ($idLanjut ? '?halaman=pesan&produk=' . $idLanjut : ''), true, 303);
                exit;
            }
            if ($halamanPelanggan === 'pesan' && $akunPelanggan) {
                if (!$idLanjut) {
                    throw new OlshopTokoInput('Produk tidak ditemukan.');
                }
                // Pembeli berasal dari sesi login, bukan dari input form ataupun URL.
                $simpan = olshopBuatPesanan($koneksi, [
                    'id'=>$idLanjut, 'pembeli'=>(int)$akunPelanggan['id'],
                    'jumlah'=>$_POST['jumlah'] ?? null, 'harga_form'=>$_POST['harga_form'] ?? null,
                ]);
                $_SESSION['pelanggan_flash'] = $simpan;
                $_SESSION['pelanggan_csrf'] = bin2hex(random_bytes(32));
                header('Location: index.php?halaman=riwayat', true, 303);
                exit;
            }
            throw new OlshopTokoInput('Halaman ini tidak menerima tindakan tersebut.');
        } catch (OlshopTokoInput $e) {
            http_response_code(422);
            $errorPelanggan = $e->getMessage();
        }
    }
    if ($halamanPelanggan === 'katalog') {
        $params = [$telusur,13,($jumlahHalaman - 1) * 12];
        $daftarPelanggan = olshopQuery($koneksi, 'SELECT p.id_produk,p.nama_produk,p.harga,p.stok,
               k.nama_kategori,f.id_produk AS ada_foto
            FROM produk AS p
            LEFT JOIN kategori AS k ON k.id_kategori=p.id_kategori
            LEFT JOIN foto_produk AS f ON f.id_produk=p.id_produk
            WHERE LOCATE(?,p.nama_produk)>0
            AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=p.id_produk)
            ORDER BY p.id_produk DESC LIMIT ? OFFSET ?', 'sii', $params);
        $punyaLanjut = count($daftarPelanggan) > 12 && $jumlahHalaman < 1000000;
        $daftarPelanggan = array_slice($daftarPelanggan,0,12);
    }
    if ($halamanPelanggan === 'pesan') {
        if ($idLanjut) {
            $produkPesan = olshopQuery($koneksi, 'SELECT id_produk,nama_produk,harga,stok FROM produk WHERE id_produk=?
               AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)', 'i', [$idLanjut])[0] ?? null;
        }
        if (!$produkPesan && !$errorPelanggan) {
            http_response_code(404);
            $errorPelanggan = 'Produk tidak ditemukan.';
        }
    }
    if ($halamanPelanggan === 'riwayat') {
        $idAkun = (int)$akunPelanggan['id'];
        $ringkasPelanggan = olshopQuery($koneksi, 'SELECT COUNT(*) AS pesanan, COALESCE(SUM(jumlah_beli),0) AS unit
            FROM pesanan WHERE id_user=?','i',[$idAkun])[0];
        $daftarPelanggan = pelangganRiwayat($koneksi,$idAkun,($jumlahHalaman-1)*15);
        $punyaLanjut = count($daftarPelanggan) > 15 && $jumlahHalaman < 1000000;
        $daftarPelanggan = array_slice($daftarPelanggan,0,15);
    }
} catch (Throwable $e) {
    http_response_code(500);
    $siapPelanggan = false;
    $errorPelanggan = $e instanceof mysqli_sql_exception && $e->getCode() === 1146
        ? 'Tabel baru belum tersedia. Jalankan PASANG-DATABASE.sql di db_adminlte2.'
        : 'Permintaan belum bisa diproses. Periksa koneksi MySQL dan petunjuk pemasangan.';
    error_log('Pelanggan olshop: ' . $e->getMessage());
}
$judulPelanggan = ['katalog'=>'Katalog Toko','masuk'=>'Masuk','daftar'=>'Daftar Akun','pesan'=>'Pesan Produk','riwayat'=>'Pesanan Saya'][$halamanPelanggan];
$keDaftar = 'index.php?halaman=daftar' . ($idLanjut ? '&produk=' . $idLanjut : '');
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= olshopH($judulPelanggan) ?> | Olshop</title><link rel="stylesheet" href="pelanggan.css"></head>
<body>
<header class="top"><div class="wrap top-inner">
<a class="brand" href="index.php"><span aria-hidden="true">O</span> Olshop</a>
<nav aria-label="Menu pelanggan">
<a href="index.php">Katalog</a>
<?php if ($akunPelanggan): ?>
<a href="?halaman=riwayat">Pesanan Saya</a>
<form method="post"><input type="hidden" name="token" value="<?= olshopH($tokenPelanggan) ?>"><button type="submit" name="tindakan" value="keluar" class="btn secondary">Keluar</button></form>
<?php else: ?><a class="btn secondary" href="?halaman=masuk">Masuk</a><?php endif; ?>
</nav></div></header>
<main class="wrap">
<header class="hero">
<p class="kicker"><?= $halamanPelanggan === 'katalog' ? 'ETALASE PELANGGAN' : 'OLSHOP · PELANGGAN' ?></p>
<h1><?= olshopH($judulPelanggan) ?></h1>
<?php if ($halamanPelanggan === 'katalog'): ?>
<p>Lihat produk, harga, dan stok langsung dari toko.</p>
<form action="index.php" class="search" method="get"><label for="cari">Cari produk</label><div>
<input id="cari" name="q" type="search" value="<?= olshopH($telusur) ?>" placeholder="Misalnya: Mouse Wireless" maxlength="100"><button class="btn">Cari</button></div></form>
<?php elseif ($akunPelanggan): ?><p>Halo, <?= olshopH($akunPelanggan['nama']) ?>.</p><?php endif; ?>
</header>

<?php if ($flashPelanggan): ?><p class="notice success" role="status"><?= olshopH($flashPelanggan) ?></p><?php endif; ?>
<?php if ($errorPelanggan): ?><p class="notice danger" role="alert"><?= olshopH($errorPelanggan) ?></p><?php endif; ?>

<?php if ($siapPelanggan): ?>
<?php if ($halamanPelanggan === 'katalog'): ?>
<?php if (!$daftarPelanggan): ?><p class="notice"><?= $telusur === '' ? 'Belum ada produk di halaman ini.' : 'Tidak ada produk yang cocok.' ?></p><?php endif; ?>
<div class="grid">
<?php foreach ($daftarPelanggan as $p): $idP = (int)$p['id_produk']; ?>
<article class="card">
<?php if ($p['ada_foto'] !== null): ?>
<div class="art"><img loading="lazy" src="foto.php?id=<?= $idP ?>" alt="<?= olshopH($p['nama_produk']) ?>"></div>
<?php else: ?><div class="art placeholder"><span aria-hidden="true">◇</span><small>Foto belum tersedia</small></div><?php endif; ?>
<div class="body">
<p class="kicker"><?= olshopH($p['nama_kategori'] ?? 'Tanpa kategori') ?></p>
<h2><?= olshopH($p['nama_produk']) ?></h2>
<p class="price"><?= olshopH(olshopRp($p['harga'])) ?></p>
<p class="stock"><?= (int)$p['stok'] > 0 ? 'Stok: ' . (int)$p['stok'] : 'Stok habis' ?></p>
<?php if ((int)$p['stok'] > 0): ?><a class="btn" href="<?= olshopH($akunPelanggan ? '?halaman=pesan&produk='.$idP : pelangganTautanMasuk($idP)) ?>">Pesan</a><?php endif; ?>
</div></article>
<?php endforeach; ?>
</div>
<?php elseif (in_array($halamanPelanggan,['masuk','daftar'],true)): ?>
<form class="form" method="post">
<input type="hidden" name="token" value="<?= olshopH($tokenPelanggan) ?>">
<?php if ($halamanPelanggan === 'daftar'): ?><label>Nama <input name="nama" autocomplete="name" maxlength="100" required></label><?php endif; ?>
<label>Email <input type="email" name="email" autocomplete="username" maxlength="100" required></label>
<label>Kata sandi <input type="password" name="password" autocomplete="<?= $halamanPelanggan === 'daftar' ? 'new-password' : 'current-password' ?>" maxlength="72" <?= $halamanPelanggan === 'daftar' ? 'minlength="10"' : '' ?> required></label>
<button class="btn"><?= $halamanPelanggan === 'daftar' ? 'Buat Akun' : 'Masuk' ?></button>
<?php if ($halamanPelanggan === 'masuk'): ?><p>Belum punya akun? <a href="<?= olshopH($keDaftar) ?>">Daftar pelanggan</a>.</p>
<?php else: ?><p>Sudah punya akun? <a href="<?= olshopH(pelangganTautanMasuk($idLanjut)) ?>">Masuk</a>.</p><?php endif; ?>
</form>
<?php elseif ($halamanPelanggan === 'pesan' && $produkPesan): ?>
<section class="form"><h2><?= olshopH($produkPesan['nama_produk']) ?></h2>
<p>Harga satuan <strong><?= olshopH(olshopRp($produkPesan['harga'])) ?></strong> · Stok <?= (int)$produkPesan['stok'] ?></p>
<?php if ((int)$produkPesan['stok'] > 0): ?>
<form method="post">
<input type="hidden" name="token" value="<?= olshopH($tokenPelanggan) ?>">
<input type="hidden" name="harga_form" value="<?= (int)$produkPesan['harga'] ?>">
<label>Jumlah pesanan <input type="number" name="jumlah" min="1" max="<?= (int)$produkPesan['stok'] ?>" value="1" required></label>
<p>Pesanan langsung tercatat dan stok berkurang saat disimpan. Tidak ada pembayaran online.</p>
<button class="btn">Simpan Pesanan</button> <a class="btn secondary" href="index.php">Batal</a>
</form>
<?php else: ?><p>Produk ini sedang habis.</p><?php endif; ?>
</section>
<?php elseif ($halamanPelanggan === 'riwayat'): ?>
<div class="summary"><div><small>Pesanan saya</small><strong><?= (int)$ringkasPelanggan['pesanan'] ?></strong></div>
<div><small>Total unit dipesan</small><strong><?= (int)$ringkasPelanggan['unit'] ?></strong></div></div>
<?php if (!$daftarPelanggan): ?><p class="notice">Tidak ada pesanan pada halaman ini. <a href="index.php">Kembali ke katalog</a>.</p>
<?php else: ?>
<div class="table-box"><table><thead><tr><th scope="col">Pesanan</th><th scope="col">Produk</th><th scope="col">Jumlah</th><th scope="col">Total</th><th scope="col">Tanggal</th><th scope="col">Status Pesanan</th></tr></thead>
<tbody><?php foreach ($daftarPelanggan as $o): ?>
<tr><th scope="row">#<?= (int)$o['id_pesanan'] ?></th><td><?= olshopH($o['nama_produk'] ?? 'Produk tidak tersedia') ?></td>
<td><?= (int)$o['jumlah_beli'] ?></td><td class="nowrap"><?= olshopH(olshopRp($o['total_harga'])) ?></td><td class="nowrap"><?= olshopH($o['tanggal_pesan'] ?? '–') ?></td><td><?= olshopH(olshopStatusLabel($o['status_pesanan'])) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php endif; ?>
<?php if (in_array($halamanPelanggan,['katalog','riwayat'],true) && ($jumlahHalaman > 1 || $punyaLanjut)):
$basis = '?halaman=' . $halamanPelanggan . ($telusur !== '' ? '&q=' . rawurlencode($telusur) : '') . '&p=';
?>
<nav class="pager" aria-label="Halaman daftar">
<?php if ($jumlahHalaman > 1): ?><a class="btn secondary" href="<?= olshopH($basis.($jumlahHalaman-1)) ?>">Sebelumnya</a><?php endif; ?>
<?php if ($punyaLanjut): ?><a class="btn secondary" href="<?= olshopH($basis.($jumlahHalaman+1)) ?>">Berikutnya</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
</main><footer class="wrap">Olshop · Toko pelanggan lokal</footer></body></html>
