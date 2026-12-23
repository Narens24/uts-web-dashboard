<?php
// OLSHOP-KELOLA-V1

require_once __DIR__ . '/toko-lib.php';

function olshopRentangLaporan(string $tanggal, int $hari): array {
    if (!in_array($hari, [7, 30], true)) {
        throw new InvalidArgumentException('Pilihan periode tidak didukung.');
    }
    $akhir = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if (!$akhir || $akhir->format('Y-m-d') !== $tanggal) {
        throw new RuntimeException('Tanggal MySQL tidak bisa dibaca.');
    }
    $awal = $akhir->modify('-' . ($hari - 1) . ' days');
    return [$awal, $akhir, $akhir->modify('+1 day')];
}

function olshopBentukLaporan(DateTimeImmutable $awal, DateTimeImmutable $besok, array $agregat): array {
    $peta = [];
    foreach ($agregat as $a) {
        $peta[$a['hari']] = $a;
    }
    $seri = [];
    $totalPesanan = $totalUnit = 0;
    $totalNilai = $puncak = 0.0;
    foreach (new DatePeriod($awal, new DateInterval('P1D'), $besok) as $tanggal) {
        $kunci = $tanggal->format('Y-m-d');
        $a = $peta[$kunci] ?? [];
        $pesanan = (int) ($a['pesanan'] ?? 0);
        $unit = (int) ($a['unit'] ?? 0);
        $nilai = (float) ($a['nilai'] ?? 0);
        $seri[] = ['hari' => $kunci, 'label' => $tanggal->format('d/m'), 'pesanan' => $pesanan, 'unit' => $unit, 'nilai' => $nilai];
        $totalPesanan += $pesanan;
        $totalUnit += $unit;
        $totalNilai += $nilai;
        $puncak = max($puncak, $nilai);
    }
    return ['seri' => $seri, 'pesanan' => $totalPesanan, 'unit' => $totalUnit, 'nilai' => $totalNilai, 'puncak' => $puncak];
}

function olshopAmbilLaporan(mysqli $db, int $hari, bool $detail = true): array {
    $tanggal = olshopQuery($db, 'SELECT CURRENT_DATE() AS tanggal')[0]['tanggal'] ?? '';
    [$awal, $akhir, $besok] = olshopRentangLaporan((string) $tanggal, $hari);
    $tanggalSQL = [$awal->format('Y-m-d'), $besok->format('Y-m-d')];
    $agregat = olshopQuery($db, 'SELECT DATE(tanggal_pesan) AS hari, COUNT(*) AS pesanan,
        COALESCE(SUM(jumlah_beli),0) AS unit, COALESCE(SUM(total_harga),0) AS nilai
        FROM pesanan WHERE tanggal_pesan >= ? AND tanggal_pesan < ?
        GROUP BY DATE(tanggal_pesan) ORDER BY hari', 'ss', $tanggalSQL);
    $ringkas = olshopBentukLaporan($awal, $besok, $agregat);
    $stokRendah = olshopQuery($db, 'SELECT COUNT(*) AS total FROM produk WHERE stok <= 5
                 AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)');
    $ringkas['stok_rendah'] = (int) ($stokRendah[0]['total'] ?? 0);
    $ringkas['periode'] = $awal->format('d/m/Y') . ' – ' . $akhir->format('d/m/Y');
    if ($detail) {
        $ringkas['terbaru'] = olshopQuery($db, 'SELECT o.id_pesanan,o.tanggal_pesan,o.jumlah_beli,o.total_harga,
            p.nama_produk,u.nama AS pembeli,u.id AS profil_id
            FROM pesanan AS o LEFT JOIN produk AS p ON p.id_produk=o.id_produk
            LEFT JOIN `user` AS u ON u.id=o.id_user
            WHERE o.tanggal_pesan >= ? AND o.tanggal_pesan < ?
            ORDER BY o.tanggal_pesan DESC,o.id_pesanan DESC LIMIT 10', 'ss', $tanggalSQL);
        $ringkas['stok'] = olshopQuery($db, 'SELECT id_produk,nama_produk,stok
            FROM produk WHERE stok <= 5 AND NOT EXISTS
                (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)
                 ORDER BY stok ASC,id_produk DESC LIMIT 10');
    }
    return $ringkas;
}
