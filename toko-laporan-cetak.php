<?php
require_once __DIR__ . '/wajib-admin.php';
require_once __DIR__ . '/toko-laporan-data.php';
require_once __DIR__ . '/status-pesanan.php';
header('Cache-Control: no-store');
$hari = ($_GET['hari'] ?? '7') === '30' ? 30 : 7;
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/koneksi.php';
    $koneksi->set_charset('utf8mb4');
    $tanggal = olshopQuery($koneksi, 'SELECT CURRENT_DATE() AS tanggal')[0]['tanggal'];
    [$awal, $akhir, $besok] = olshopRentangLaporan($tanggal, $hari);
    // Seluruh transaksi pada periode, bukan hanya 10 pesanan terakhir.
    $pesanan = olshopQuery($koneksi, 'SELECT o.id_pesanan,o.tanggal_pesan,o.jumlah_beli,
        o.total_harga,o.status_pesanan,p.nama_produk,u.nama AS pembeli
        FROM pesanan AS o
        LEFT JOIN produk AS p ON p.id_produk=o.id_produk
        LEFT JOIN `user` AS u ON u.id=o.id_user
        WHERE o.tanggal_pesan>=? AND o.tanggal_pesan<?
        ORDER BY o.tanggal_pesan ASC,o.id_pesanan ASC',
        'ss', [$awal->format('Y-m-d'), $besok->format('Y-m-d')]);
    $jumlahUnit = 0;
    $nilai = 0;
    foreach ($pesanan as $o) {
        $jumlahUnit += (int)$o['jumlah_beli'];
        $nilai += (float)$o['total_harga'];
    }
} catch (Throwable $e) {
    http_response_code(500);
    error_log('Cetak laporan: '.$e->getMessage());
    exit('Laporan cetak gagal dimuat. Pastikan MySQL aktif, login admin dan paket Status Pesanan telah terpasang.');
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Penjualan Admin Olshop <?= $akhir->format('Y-m-d') ?></title>
<link rel="stylesheet" href="toko-laporan-cetak.css">
</head><body>
<div class="toolbar"><a href="toko-laporan.php?hari=<?= $hari ?>">← Kembali ke laporan</a>
<a href="?hari=7">7 hari</a><a href="?hari=30">30 hari</a>
<button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
<main class="sheet">
<header class="title"><p class="brand">ADMIN OLSHOP</p><h1>Laporan Penjualan</h1>
<p>Periode <?= $awal->format('d/m/Y') ?> – <?= $akhir->format('d/m/Y') ?> (<?= $hari ?> hari)</p></header>
<section class="totals" aria-label="Ringkasan">
<div><span>Total pesanan</span><strong><?= count($pesanan) ?></strong></div>
<div><span>Total unit dipesan</span><strong><?= $jumlahUnit ?></strong></div>
<div><span>Total nilai pesanan</span><strong><?= olshopH(olshopRp($nilai)) ?></strong></div>
</section>
<p class="note">Berdasarkan tanggal pemesanan dan harga saat transaksi dicatat. Nilai mencakup semua status, termasuk pesanan dibatalkan; bukan bukti pembayaran atau pendapatan bersih.</p>
<h2>Rincian transaksi</h2>
<div class="scroll"><table>
<colgroup><col class="id"><col class="tanggal"><col class="pelanggan"><col class="produk"><col class="qty"><col class="nilai"><col class="status"></colgroup>
<thead><tr><th>No. pesanan</th><th>Tanggal</th><th>Pelanggan</th><th>Produk</th><th class="angka">Qty</th><th class="angka">Total harga</th><th>Status</th></tr></thead>
<tbody>
<?php if (!$pesanan): ?><tr><td colspan="7">Tidak ada pesanan pada periode ini.</td></tr><?php endif; ?>
<?php foreach ($pesanan as $o): ?>
<tr><td>#<?= (int)$o['id_pesanan'] ?></td><td><?= olshopH($o['tanggal_pesan']) ?></td>
<td><?= olshopH($o['pembeli'] ?? 'Tidak tersedia') ?></td><td><?= olshopH($o['nama_produk'] ?? 'Tidak tersedia') ?></td>
<td class="angka"><?= (int)$o['jumlah_beli'] ?></td><td class="angka"><?= olshopH(olshopRp($o['total_harga'])) ?></td>
<td><?= olshopH(olshopStatusLabel($o['status_pesanan'])) ?></td></tr>
<?php endforeach; ?>
<tr class="grand"><th colspan="4" scope="row">Total keseluruhan</th><td class="angka"><?= $jumlahUnit ?></td><td class="angka"><?= olshopH(olshopRp($nilai)) ?></td><td></td></tr>
</tbody></table></div>
<footer class="foot">Laporan dihasilkan dari database Admin Olshop. Tanggal laporan: <?= $akhir->format('d/m/Y') ?>.</footer>
</main></body></html>
