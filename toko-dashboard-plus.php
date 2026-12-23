<?php
// Pengganti baris include panel lama, bukan pengganti index.php.
require_once __DIR__ . '/toko-laporan-data.php';
$olshopPlus = null;
if (olshopTokoLokal() && isset($koneksi) && $koneksi instanceof mysqli) {
    try {
        $olshopPlus = olshopAmbilLaporan($koneksi, 7, false);
    } catch (Throwable $e) {
        error_log('Olshop: ringkasan dashboard sementara tidak bisa dimuat.');
    }
}
?>
<?php if ($olshopPlus !== null): ?>
<link rel="stylesheet" href="toko-laporan.css">
<div class="container-fluid">
  <section class="olshop-plus" aria-labelledby="olshop-plus-judul">
    <div class="olshop-plus-head">
      <div><p class="olshop-plus-kicker">RINGKASAN TOKO · 7 HARI</p><h2 id="olshop-plus-judul">Penjualan &amp; Persediaan</h2></div>
      <a class="olshop-plus-btn" href="toko-laporan.php">Buka Laporan</a>
    </div>
    <div class="olshop-plus-grid">
      <div><span>Nilai pesanan</span><strong><?= olshopH(olshopRp($olshopPlus['nilai'])) ?></strong></div>
      <div><span>Pesanan tercatat</span><strong><?= $olshopPlus['pesanan'] ?> pesanan</strong></div>
      <div><span>Stok ≤ 5 · saat ini</span><strong><?= $olshopPlus['stok_rendah'] ?> produk</strong></div>
    </div>
  </section>
</div>
<?php endif; ?>
<?php require __DIR__ . '/toko-panel-dashboard.php'; ?>
