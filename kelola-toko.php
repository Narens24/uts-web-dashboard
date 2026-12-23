<?php
// OLSHOP-STATUS-V1
require_once __DIR__ . '/wajib-admin.php';
require_once __DIR__ . '/kelola-toko-data.php';
require_once __DIR__ . '/status-pesanan.php';
if (!defined('OLSHOP_ARSIP_AKTIF')) {
    http_response_code(503);
    exit('Kelola Toko belum dipasang. Ikuti BACA-DULU.txt untuk menjalankan pasang-kelola.php.');
}
// Sesi formulir ini terpisah dari akun dan analitik dashboard.
session_name('OlshopKelola');
session_set_cookie_params(['path'=>olshopAdminCookiePath(),'httponly'=>true,'samesite'=>'Strict',
    'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
// Pulihkan cookie sesi form setelah pengecekan login admin.
$idSesiKelola=$_COOKIE[session_name()] ?? '';
if (is_string($idSesiKelola) && preg_match('/\A[A-Za-z0-9,-]{22,256}\z/',$idSesiKelola)) {
    session_id($idSesiKelola);
}
session_start(['use_strict_mode'=>1,'use_only_cookies'=>1]);
$tokenKelola=$_SESSION['kelola_token'] ?? ($_SESSION['kelola_token']=bin2hex(random_bytes(32)));
$infoKelola=$_SESSION['kelola_info'] ?? ''; unset($_SESSION['kelola_info']);
$viewKelola=($_GET['bagian'] ?? '')==='pesanan' ? 'pesanan' : 'produk';
$statusKelola=$_GET['status'] ?? 'semua';
if (!in_array($statusKelola,['semua','aktif','arsip'],true)) $statusKelola='semua';
$qKelola=is_string($_GET['q'] ?? null) && strlen($_GET['q'])<=180 && preg_match('//u',$_GET['q']) ? trim($_GET['q']) : '';
$pKelola=filter_input(INPUT_GET,'p',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]) ?: 1;
$barisKelola=[]; $errKelola=''; $gagalMuat=false;
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $csrf=$_POST['token'] ?? '';
        if (!is_string($csrf) || !hash_equals($tokenKelola,$csrf)) {
            throw new OlshopTokoInput('Form sudah tidak berlaku. Muat ulang halaman sebelum mencoba lagi.');
        }
        $_SESSION['kelola_info']=$viewKelola==='pesanan'
            ? olshopStatusSimpan($koneksi,$_POST)
            : olshopKelolaUbah($koneksi,$_POST);
        $_SESSION['kelola_token']=bin2hex(random_bytes(32));
        header('Location: kelola-toko.php'.($viewKelola==='pesanan' ? '?'.http_build_query([
            'bagian'=>'pesanan','q'=>$qKelola,'p'=>$pKelola
        ]) : ''),true,303);
        exit;
    }
} catch (OlshopTokoInput $e) {
    http_response_code(422); $errKelola=$e->getMessage();
} catch (Throwable $e) {
    http_response_code(500); $errKelola='Perubahan tidak bisa disimpan. Periksa MySQL dan pemasangan fitur toko.';
    error_log('Kelola stok: '.$e->getMessage());
}
try {
    $barisKelola=$viewKelola==='produk' ? olshopKelolaProduk($koneksi,$statusKelola,$qKelola,($pKelola-1)*15)
                                         : olshopKelolaPesanan($koneksi,$qKelola,($pKelola-1)*15);
} catch (Throwable $e) {
    http_response_code(500); $gagalMuat=true; $errKelola='Data belum bisa ditampilkan. Cek MySQL dan jalankan PASANG-ARSIP-PRODUK.sql.';
    error_log('Kelola toko: '.$e->getMessage());
}
$lanjutKelola=count($barisKelola)>15 && $pKelola<1000000;
$barisKelola=array_slice($barisKelola,0,15);
$linkKelola='kelola-toko.php?'.http_build_query(['bagian'=>$viewKelola,'status'=>$statusKelola,'q'=>$qKelola]);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kelola Toko | Admin Olshop</title><link rel="stylesheet" href="toko-admin.css"><link rel="stylesheet" href="kelola-toko.css"></head>
<body class="olshop-shop">
<aside class="olshop-side"><a class="olshop-brand" href="index.php"><span>TO</span> Admin Olshop</a>
<nav aria-label="Menu admin"><a href="index.php">Dashboard</a><a href="kelola-toko.php">Kelola Produk</a><a href="?bagian=pesanan">Riwayat Pesanan</a><a href="toko-laporan.php">Laporan Penjualan</a><a href="keluar-admin.php">Keluar Admin</a></nav></aside>
<main class="olshop-main"><header class="olshop-hero"><p class="olshop-kicker">ADMIN OLSHOP</p>
<h1><?= $viewKelola==='produk' ? 'Kelola Produk' : 'Riwayat Pesanan' ?></h1>
<p><?= $viewKelola==='produk' ? 'Tambah barang, ubah detail atau foto, atur persediaan, dan arsipkan barang yang tidak dijual.' : 'Telusuri semua pesanan dan lihat siapa yang memesannya.' ?></p>
<div class="olshop-actions">
<?php if ($viewKelola==='produk'): ?><a class="olshop-btn olshop-primary" href="toko.php?view=tambah">+ Tambah Produk</a><a class="olshop-btn" href="?bagian=pesanan">Riwayat Pesanan</a>
<?php else: ?><a class="olshop-btn" href="kelola-toko.php">Kembali ke Produk</a><?php endif; ?>
</div></header>
<?php if ($infoKelola): ?><p class="olshop-alert" role="status"><?= olshopH($infoKelola) ?></p><?php endif; ?>
<?php if ($errKelola): ?><p class="olshop-alert olshop-error" role="alert"><?= olshopH($errKelola) ?></p><?php endif; ?>
<form method="get" class="kelola-filter">
<input type="hidden" name="bagian" value="<?= olshopH($viewKelola) ?>">
<label><?= $viewKelola==='produk' ? 'Cari produk' : 'Cari pembeli, produk, atau nomor pesanan' ?> <input name="q" value="<?= olshopH($qKelola) ?>" maxlength="100"></label>
<?php if ($viewKelola==='produk'): ?><label>Status
<select name="status">
<?php foreach (['semua'=>'Semua','aktif'=>'Aktif','arsip'=>'Arsip'] as $k=>$judul): ?><option value="<?= olshopH($k) ?>"<?= $statusKelola===$k ? ' selected' : '' ?>><?= olshopH($judul) ?></option><?php endforeach; ?>
</select></label><?php endif; ?>
<button class="olshop-btn olshop-primary">Cari</button>
</form>
<?php if (!$gagalMuat && !$barisKelola): ?><p class="olshop-alert">Tidak ada data yang cocok.</p><?php endif; ?>
<?php if ($barisKelola && $viewKelola==='produk'): ?><div class="kelola-produk">
<?php foreach ($barisKelola as $p): $id=(int)$p['id_produk']; ?>
<article class="kelola-item">
<div class="kelola-foto">
<?php if ($p['foto']!==null): ?><img loading="lazy" src="pelanggan/foto.php?id=<?= $id ?>" alt="<?= olshopH($p['nama_produk']) ?>">
<?php else: ?><span>Belum ada foto</span><?php endif; ?>
</div><div class="kelola-isi">
<p class="olshop-kicker"><?= olshopH($p['nama_kategori'] ?? 'Tanpa kategori') ?> · <?= $p['arsip']===null ? 'Aktif' : 'Diarsipkan' ?></p>
<h2><?= olshopH($p['nama_produk']) ?></h2><p class="olshop-price"><?= olshopH(olshopRp($p['harga'])) ?></p>
<p>Stok: <strong><?= (int)$p['stok'] ?></strong></p>
<div class="olshop-actions"><a class="olshop-btn" href="toko.php?view=edit&amp;id=<?= $id ?>">Edit Produk</a>
<a class="olshop-btn" href="toko-foto-produk.php?id=<?= $id ?>">Ubah Foto</a></div>
<form class="kelola-stok" method="post">
<input type="hidden" name="token" value="<?= olshopH($tokenKelola) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<label>Jumlah unit <input name="jumlah" type="number" min="1" max="2147483647" value="1" required></label>
<button class="olshop-btn" name="aksi" value="tambah">Tambah Stok</button>
<button class="olshop-btn" name="aksi" value="kurangi">Kurangi Stok</button>
</form>
<form method="post" class="kelola-stok">
<input type="hidden" name="token" value="<?= olshopH($tokenKelola) ?>"><input type="hidden" name="id" value="<?= $id ?>">
<?php if ($p['arsip']===null): ?><button class="olshop-btn" name="aksi" value="arsipkan">Arsipkan Produk</button>
<?php else: ?><button class="olshop-btn olshop-primary" name="aksi" value="aktifkan">Aktifkan Kembali</button><?php endif; ?>
</form>
</div></article>
<?php endforeach; ?></div><?php endif; ?>
<?php if ($barisKelola && $viewKelola==='pesanan'): ?><p>Pembatalan hanya mengubah status. Sesuaikan stok secara manual jika barang dikembalikan.</p><div class="kelola-tabel">
<table><thead><tr><th scope="col">Pesanan</th><th scope="col">Tanggal</th><th scope="col">Pelanggan</th><th scope="col">Produk</th><th scope="col">Jumlah</th><th scope="col">Total</th><th scope="col">Status Pesanan</th></tr></thead>
<tbody><?php foreach ($barisKelola as $o): ?><tr>
<th scope="row">#<?= (int)$o['id_pesanan'] ?></th><td><?= olshopH($o['tanggal_pesan'] ?? '–') ?></td>
<td><?php if ($o['profil']!==null): ?><a href="toko.php?view=profil&amp;id=<?= (int)$o['profil'] ?>"><?= olshopH($o['nama_pembeli'] ?? 'Tanpa nama') ?></a>
<?php else: ?>Pelanggan tidak ditemukan (#<?= (int)$o['id_user'] ?>)<?php endif; ?></td>
<td><?= olshopH($o['nama_produk'] ?? ('Produk #' . (int)$o['id_produk'])) ?></td>
<td><?= (int)$o['jumlah_beli'] ?></td><td><?= olshopH(olshopRp($o['total_harga'])) ?></td>
<td><strong><?= olshopH(olshopStatusLabel($o['status_pesanan'])) ?></strong>
<?php $opsiStatus=olshopStatusPilihan($o['status_pesanan']); if ($opsiStatus): ?>
<form method="post" class="kelola-stok">
<input type="hidden" name="token" value="<?= olshopH($tokenKelola) ?>">
<input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>">
<input type="hidden" name="status_lama" value="<?= olshopH($o['status_pesanan'] ?? 'lama') ?>">
<label>Ubah status #<?= (int)$o['id_pesanan'] ?>
<select name="status_baru" required><option value="">Pilih status</option>
<?php foreach ($opsiStatus as $kode): ?><option value="<?= olshopH($kode) ?>"><?= olshopH(olshopStatusLabel($kode)) ?></option><?php endforeach; ?>
</select></label>
<button class="olshop-btn" type="submit">Simpan</button>
</form><?php endif; ?></td>
</tr><?php endforeach; ?></tbody></table>
</div><?php endif; ?>
<nav class="olshop-actions" aria-label="Halaman hasil">
<?php if ($pKelola>1): ?><a class="olshop-btn" href="<?= olshopH($linkKelola.'&p='.($pKelola-1)) ?>">Sebelumnya</a><?php endif; ?>
<?php if ($lanjutKelola): ?><a class="olshop-btn" href="<?= olshopH($linkKelola.'&p='.($pKelola+1)) ?>">Berikutnya</a><?php endif; ?>
</nav></main></body></html>
