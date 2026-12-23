<?php
// OLSHOP-STATUS-V1
require_once __DIR__ . '/toko-lib.php';
function olshopKelolaMesin(mysqli $db): bool {
    $r=olshopQuery($db,"SELECT COUNT(*) AS siap FROM information_schema.TABLES
      WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('produk','pesanan','arsip_produk') AND ENGINE='InnoDB'");
    return (int)($r[0]['siap'] ?? 0) === 3;
}
function olshopKelolaUbah(mysqli $db, array $data): string {
    $id=olshopAngka($data,'id',1,2147483647);
    $aksi=$data['aksi'] ?? '';
    if (!in_array($aksi,['tambah','kurangi','arsipkan','aktifkan'],true)) {
        throw new OlshopTokoInput('Pilih tindakan yang valid.');
    }
    $jumlah=in_array($aksi,['tambah','kurangi'],true)
        ? olshopAngka($data,'jumlah',1,2147483647) : 0;
    if (!olshopKelolaMesin($db)) {
        throw new OlshopTokoInput('Tabel produk, pesanan, dan arsip_produk harus tersedia dan memakai InnoDB.');
    }
    $db->begin_transaction();
    try {
        // Urutan kunci sama seperti saat checkout: kunci produk dahulu.
        $p=olshopQuery($db,'SELECT stok FROM produk WHERE id_produk=? FOR UPDATE','i',[$id])[0] ?? null;
        if (!$p) throw new OlshopTokoInput('Produk tidak ditemukan.');
        $stok=max(0,(int)$p['stok']);
        if ($aksi === 'tambah' || $aksi === 'kurangi') {
            if ($aksi==='kurangi' && $jumlah>$stok) {
                throw new OlshopTokoInput('Jumlah pengurangan melebihi stok yang tersedia.');
            }
            if ($aksi==='tambah' && $jumlah>2147483647-$stok) {
                throw new OlshopTokoInput('Stok baru melebihi batas yang bisa disimpan.');
            }
            $baru=$aksi==='tambah' ? $stok+$jumlah : $stok-$jumlah;
            olshopQuery($db,'UPDATE produk SET stok=? WHERE id_produk=?','ii',[$baru,$id]);
            $hasil='Stok produk sekarang '.$baru.'.';
        } elseif ($aksi==='arsipkan') {
            if (!olshopQuery($db,'SELECT id_produk FROM arsip_produk WHERE id_produk=? FOR UPDATE','i',[$id])) {
                olshopQuery($db,'INSERT INTO arsip_produk (id_produk) VALUES (?)','i',[$id]);
            }
            $hasil='Produk diarsipkan dan tidak tampil di katalog. Riwayatnya tetap ada.';
        } else {
            olshopQuery($db,'DELETE FROM arsip_produk WHERE id_produk=?','i',[$id]);
            $hasil='Produk diaktifkan kembali dengan stok yang sama.';
        }
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
function olshopKelolaProduk(mysqli $db,string $status,string $q,int $offset): array {
    $s='SELECT p.id_produk,p.nama_produk,p.harga,p.stok,k.nama_kategori,
       a.id_produk AS arsip,f.id_produk AS foto FROM produk AS p
       LEFT JOIN kategori AS k ON k.id_kategori=p.id_kategori
       LEFT JOIN arsip_produk AS a ON a.id_produk=p.id_produk
       LEFT JOIN foto_produk AS f ON f.id_produk=p.id_produk
       WHERE (?=\'\' OR LOCATE(?,p.nama_produk)>0)';
    if ($status==='aktif') $s.=' AND a.id_produk IS NULL';
    if ($status==='arsip') $s.=' AND a.id_produk IS NOT NULL';
    return olshopQuery($db,$s.' ORDER BY p.id_produk DESC LIMIT 16 OFFSET ?','ssi',[$q,$q,$offset]);
}
function olshopKelolaPesanan(mysqli $db,string $q,int $offset): array {
    return olshopQuery($db,'SELECT o.id_pesanan,o.id_user,o.id_produk,o.jumlah_beli,o.total_harga,o.tanggal_pesan,o.status_pesanan,
       p.nama_produk, u.nama AS nama_pembeli, u.id AS profil
       FROM pesanan AS o LEFT JOIN produk AS p ON p.id_produk=o.id_produk
       LEFT JOIN `user` AS u ON u.id=o.id_user
       WHERE (?=\'\' OR LOCATE(?,COALESCE(u.nama,\'\'))>0
         OR LOCATE(?,COALESCE(p.nama_produk,\'\'))>0 OR CAST(o.id_pesanan AS CHAR)=?)
       ORDER BY o.tanggal_pesan DESC,o.id_pesanan DESC LIMIT 16 OFFSET ?','ssssi',[$q,$q,$q,$q,$offset]);
}
