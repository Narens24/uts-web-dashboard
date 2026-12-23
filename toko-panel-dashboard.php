<?php
require_once __DIR__ . '/toko-lib.php';
if (!olshopTokoLokal() || !isset($koneksi) || !($koneksi instanceof mysqli)) {
    return;
}
try {
    $previewProdukToko = olshopProduk($koneksi, 3);
} catch (Throwable $e) {
    error_log('Olshop: preview katalog tidak bisa dimuat.');
    return;
}
?>
<link rel="stylesheet" href="toko-admin.css">
<div class="container-fluid">
  <section class="olshop-preview" aria-labelledby="olshop-preview-title">
    <div class="olshop-preview-head">
      <div>
        <p class="olshop-kicker mb-0">ETALASE TOKO</p>
        <h2 id="olshop-preview-title">Produk terbaru</h2>
      </div>
      <div class="olshop-actions">
        <a class="olshop-btn" href="toko.php">Lihat katalog</a>
        <a class="olshop-btn olshop-primary" href="toko.php?view=tambah">+ Tambah Produk</a>
      </div>
    </div>
    <?php if (!$previewProdukToko): ?>
      <p class="olshop-muted">Belum ada produk.</p>
    <?php else: ?>
      <div class="olshop-grid">
        <?php foreach ($previewProdukToko as $kartuToko): require __DIR__ . '/toko-card.php'; endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
