<?php
// OLSHOP-LOGIN-ADMIN
require_once __DIR__ . '/wajib-admin.php';

require_once __DIR__ . '/toko-laporan-data.php';
if (!olshopTokoLokal()) {
    http_response_code(403);
    exit('Laporan toko hanya tersedia di localhost.');
}
header('Cache-Control: no-store');
$hariLaporan = ($_GET['hari'] ?? '7') === '30' ? 30 : 7;
$dataLaporan = null;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/koneksi.php';
    if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
        throw new RuntimeException('Koneksi MySQL tidak tersedia.');
    }
    $koneksi->set_charset('utf8mb4');
    $dataLaporan = olshopAmbilLaporan($koneksi, $hariLaporan);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Olshop: laporan tidak bisa dimuat: ' . $e->getMessage());
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Penjualan | Admin Olshop</title>
<link rel="stylesheet" href="toko-admin.css"><link rel="stylesheet" href="toko-laporan.css">
</head>
<body class="olshop-report">
<header class="olshop-report-nav">
  <a href="index.php">Admin Olshop</a>
  <nav aria-label="Navigasi laporan">
    <a class="olshop-plus-btn" href="index.php">Dashboard</a>
    <a class="olshop-plus-btn" href="toko.php">Katalog</a>
    <a class="olshop-plus-btn" href="pesanan.php">Daftar Pesanan</a>
  </nav>
</header>
<main class="olshop-report-main">
  <header class="olshop-report-hero">
    <p class="olshop-plus-kicker">DATA DARI MYSQL</p>
    <h1>Laporan Penjualan</h1>
    <p>Nilai pesanan harian, transaksi terbaru, dan produk yang perlu ditambah stok.</p>
    <nav aria-label="Periode laporan">
      <a href="?hari=7"<?= $hariLaporan === 7 ? ' aria-current="page"' : '' ?> class="olshop-plus-btn">7 hari</a>
      <a href="?hari=30"<?= $hariLaporan === 30 ? ' aria-current="page"' : '' ?> class="olshop-plus-btn">30 hari</a>
      <?php if ($dataLaporan !== null): ?><a href="toko-laporan-cetak.php?hari=<?= $hariLaporan ?>" class="olshop-plus-btn">Cetak Laporan</a><?php endif; ?>

    </nav>
  </header>
  <?php if ($dataLaporan === null): ?>
    <p role="alert" class="olshop-report-block">Laporan tidak bisa dimuat. Pastikan MySQL aktif dan koneksi.php menunjuk ke database toko.</p>
  <?php else: ?>
  <section class="olshop-plus" aria-labelledby="olshop-ringkas-judul">
    <div class="olshop-plus-head">
      <h2 id="olshop-ringkas-judul">Ringkasan periode</h2>
      <span><?= olshopH($dataLaporan['periode']) ?></span>
    </div>
    <div class="olshop-plus-grid">
      <div><span>Nilai pesanan</span><strong><?= olshopH(olshopRp($dataLaporan['nilai'])) ?></strong></div>
      <div><span>Pesanan</span><strong><?= $dataLaporan['pesanan'] ?></strong></div>
      <div><span>Unit dipesan</span><strong><?= $dataLaporan['unit'] ?></strong></div>
    </div>
    <p class="olshop-report-note">Berdasarkan total harga pesanan tercatat, bukan pembayaran yang sudah diterima.</p>
  </section>
  <section class="olshop-report-block" aria-labelledby="olshop-grafik-judul">
    <h2 id="olshop-grafik-judul">Nilai pesanan per hari</h2>
    <?php if ($dataLaporan['pesanan'] === 0): ?>
      <p>Belum ada pesanan pada periode ini.</p>
    <?php endif; ?>
    <div class="olshop-scroll">
      <div class="olshop-bars" style="--hari:<?= $hariLaporan ?>" aria-hidden="true">
        <?php foreach ($dataLaporan['seri'] as $d):
          $bar = $dataLaporan['puncak'] > 0 ? round(max(0, $d['nilai']) / $dataLaporan['puncak'] * 100, 2) : 0;
        ?>
          <div class="olshop-bar-item" title="<?= olshopH($d['hari'] . ': ' . olshopRp($d['nilai'])) ?>">
            <div class="olshop-bar-track"><span style="--hasil:<?= $bar ?>%"></span></div>
            <span><?= olshopH($d['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <details class="olshop-data-detail">
      <summary>Lihat angka per hari</summary>
      <div class="olshop-scroll"><table class="olshop-report-table">
        <thead><tr><th scope="col">Tanggal</th><th scope="col">Pesanan</th><th scope="col">Unit</th><th scope="col">Nilai</th></tr></thead>
        <tbody><?php foreach ($dataLaporan['seri'] as $d): ?>
          <tr><td><?= olshopH($d['label']) ?></td><td><?= $d['pesanan'] ?></td><td><?= $d['unit'] ?></td><td><?= olshopH(olshopRp($d['nilai'])) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </details>
  </section>
  <section class="olshop-report-block" aria-labelledby="olshop-pesanan-judul">
    <div class="olshop-plus-head"><h2 id="olshop-pesanan-judul">Pesanan terbaru</h2><a class="olshop-plus-btn" href="pesanan.php">Lihat Semua</a></div>
    <?php if (!$dataLaporan['terbaru']): ?><p>Belum ada pesanan pada periode ini.</p>
    <?php else: ?>
      <div class="olshop-scroll"><table class="olshop-report-table">
        <thead><tr><th scope="col">ID</th><th scope="col">Tanggal</th><th scope="col">Produk</th><th scope="col">Pengguna</th><th scope="col">Jumlah</th><th scope="col">Total</th></tr></thead>
        <tbody><?php foreach ($dataLaporan['terbaru'] as $o): ?>
          <tr>
            <td>#<?= (int)$o['id_pesanan'] ?></td><td><?= olshopH($o['tanggal_pesan']) ?></td><td><?= olshopH($o['nama_produk'] ?? 'Produk tidak tersedia') ?></td>
            <td><?php if ($o['profil_id'] !== null): ?><a href="toko.php?view=profil&amp;id=<?= (int)$o['profil_id'] ?>"><?= olshopH($o['pembeli'] ?? 'Tanpa nama') ?></a>
            <?php else: ?>Pengguna tidak tersedia<?php endif; ?></td>
            <td><?= (int)$o['jumlah_beli'] ?></td><td><?= olshopH(olshopRp($o['total_harga'])) ?></td>
          </tr>
        <?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </section>
  <section class="olshop-report-block" aria-labelledby="olshop-stok-judul">
    <h2 id="olshop-stok-judul">Stok rendah</h2>
    <p><?= $dataLaporan['stok_rendah'] ?> produk punya stok 5 atau kurang. Bagian ini menunjukkan stok saat ini, bukan stok historis.</p>
    <?php if ($dataLaporan['stok']): ?>
      <ul class="olshop-stock">
      <?php foreach ($dataLaporan['stok'] as $p): ?>
        <li><span><?= olshopH($p['nama_produk']) ?> · <strong><?= (int)$p['stok'] ?> tersisa</strong></span>
          <a class="olshop-plus-btn" href="toko.php?view=edit&amp;id=<?= (int)$p['id_produk'] ?>">Edit Produk</a></li>
      <?php endforeach; ?>
      </ul>
      <?php if ($dataLaporan['stok_rendah'] > 10): ?><p>Menampilkan 10 produk dengan stok paling sedikit.</p><?php endif; ?>
    <?php endif; ?>
  </section>
  <?php endif; ?>
</main>
</body></html>
