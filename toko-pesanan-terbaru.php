<?php
// Panel baca-saja. Koneksi mengikuti index.php; tidak mencatat kunjungan tambahan.
if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    return;
}
require_once __DIR__ . '/toko-lib.php';
if (!olshopTokoLokal()) {
    return;
}
$pesananPanelGagal = false;
try {
    $pesananPanelTerbaru = olshopQuery($koneksi, '
        SELECT o.id_pesanan, o.tanggal_pesan, o.jumlah_beli, o.total_harga,
               p.nama_produk
        FROM pesanan AS o
        LEFT JOIN produk AS p ON p.id_produk = o.id_produk
        ORDER BY o.tanggal_pesan DESC, o.id_pesanan DESC
        LIMIT 5');
} catch (Throwable $e) {
    $pesananPanelGagal = true;
    $pesananPanelTerbaru = [];
    error_log('Olshop: panel Pesanan Terbaru tidak bisa dimuat.');
}
?>
<section class="card border-secondary shadow-sm mb-4" aria-labelledby="judul-pesanan-terbaru">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div>
      <h2 class="h5 mb-1" id="judul-pesanan-terbaru">Pesanan Terbaru</h2>
      <p class="small text-body-secondary mb-0">Maksimal lima pesanan terakhir dari MySQL</p>
    </div>
    <a href="pesanan.php" class="btn btn-outline-primary btn-sm">Lihat Semua Pesanan</a>
  </div>
  <?php if ($pesananPanelGagal): ?>
    <p class="card-body mb-0" role="status">Daftar pesanan belum bisa dimuat. Coba buka halaman Daftar Pesanan.</p>
  <?php elseif (!$pesananPanelTerbaru): ?>
    <p class="card-body mb-0">Belum ada pesanan yang tercatat.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle mb-0">
        <thead>
          <tr>
            <th class="ps-3" scope="col">Pesanan</th>
            <th scope="col">Produk</th>
            <th scope="col" class="text-end">Jumlah</th>
            <th scope="col" class="text-end">Total</th>
            <th scope="col" class="text-nowrap pe-3">Tanggal</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($pesananPanelTerbaru as $barisPesananPanel): ?>
          <tr>
            <th class="ps-3" scope="row">#<?= (int)$barisPesananPanel['id_pesanan'] ?></th>
            <td><?= olshopH($barisPesananPanel['nama_produk'] ?? 'Produk tidak tersedia') ?></td>
            <td class="text-end"><?= (int)$barisPesananPanel['jumlah_beli'] ?></td>
            <td class="text-end text-nowrap"><?= olshopH(olshopRp($barisPesananPanel['total_harga'])) ?></td>
            <td class="text-nowrap pe-3"><?= olshopH($barisPesananPanel['tanggal_pesan'] ?? '–') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
