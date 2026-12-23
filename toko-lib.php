<?php
// OLSHOP-KELOLA-V1
define('OLSHOP_ARSIP_AKTIF', true);

// Fungsi pendukung. File ini tidak menampilkan atau mengubah data saat di-include.
class OlshopTokoInput extends RuntimeException {}

function olshopTokoLokal(): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return in_array($ip, ['127.0.0.1', '::1'], true)
        && preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $host) === 1;
}
function olshopH($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function olshopRp($value): string {
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}
function olshopAngka(array $data, string $key, int $min, int $max): int {
    $raw = $data[$key] ?? null;
    $n = is_string($raw) || is_int($raw) ? filter_var($raw, FILTER_VALIDATE_INT) : false;
    if ($n === false || $n < $min || $n > $max) {
        throw new OlshopTokoInput('Periksa angka pada form, lalu coba lagi.');
    }
    return $n;
}
function olshopTeks(array $data, string $key, int $max): string {
    $raw = $data[$key] ?? null;
    $s = is_string($raw) ? trim($raw) : '';
    $length = preg_match_all('/./us', $s);
    if (!$length || $length > $max) {
        throw new OlshopTokoInput('Isi nama sesuai batas karakter pada form.');
    }
    return $s;
}
function olshopQuery(mysqli $db, string $sql, string $types = '', array $values = []): array {
    $stmt = $db->prepare($sql);
    try {
        if ($types !== '') {
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result === false) {
            return [];
        }
        try {
            return $result->fetch_all(MYSQLI_ASSOC);
        } finally {
            $result->free();
        }
    } finally {
        $stmt->close();
    }
}
function olshopProduk(mysqli $db, int $limit = 120, int $offset = 0): array {
    return olshopQuery($db, 'SELECT p.id_produk,p.id_kategori,p.nama_produk,p.harga,p.stok,
          COALESCE(k.nama_kategori,\'Tanpa kategori\') AS kategori
          FROM produk AS p LEFT JOIN kategori AS k ON k.id_kategori=p.id_kategori
          WHERE NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=p.id_produk)
          ORDER BY p.id_produk DESC LIMIT ? OFFSET ?', 'ii', [$limit, $offset]);
}
function olshopSimpanProduk(mysqli $db, array $post, bool $edit): string {
    $nama = olshopTeks($post, 'nama', 150);
    $kategori = olshopAngka($post, 'kategori', 1, 2147483647);
    $harga = olshopAngka($post, 'harga', 0, 2147483647);
    $stok = olshopAngka($post, 'stok', 0, 2147483647);
    if (!olshopQuery($db, 'SELECT id_kategori FROM kategori WHERE id_kategori=?', 'i', [$kategori])) {
        throw new OlshopTokoInput('Kategori tidak ditemukan. Pilih kategori yang masih tersedia.');
    }
    if (!$edit) {
        olshopQuery($db, 'INSERT INTO produk (nama_produk,id_kategori,harga,stok) VALUES (?,?,?,?)',
            'siii', [$nama, $kategori, $harga, $stok]);
        return 'Produk baru berhasil ditambahkan.';
    }
    $id = olshopAngka($post, 'id', 1, 2147483647);
    $stokAwal = olshopAngka($post, 'stok_awal', 0, 2147483647);
    $stmt = $db->prepare('UPDATE produk SET nama_produk=?, id_kategori=?, harga=?, stok=? WHERE id_produk=? AND stok=?');
    try {
        $stmt->bind_param('siiiii', $nama, $kategori, $harga, $stok, $id, $stokAwal);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            $p = olshopQuery($db, 'SELECT nama_produk, id_kategori, harga, stok FROM produk WHERE id_produk=?', 'i', [$id])[0] ?? null;
            if (!$p || $p['nama_produk'] !== $nama || (int)$p['id_kategori'] !== $kategori
                || (int)$p['harga'] !== $harga || (int)$p['stok'] !== $stok) {
                throw new OlshopTokoInput('Data atau stok sudah berubah. Buka ulang form Edit Produk.');
            }
        }
    } finally {
        $stmt->close();
    }
    return 'Perubahan produk sudah disimpan.';
}
function olshopBuatPesanan(mysqli $db, array $post): string {
    $id = olshopAngka($post, 'id', 1, 2147483647);
    $pembeli = olshopAngka($post, 'pembeli', 1, 2147483647);
    $jumlah = olshopAngka($post, 'jumlah', 1, 2147483647);
    $hargaForm = olshopAngka($post, 'harga_form', 0, 2147483647);
    $tabel = olshopQuery($db, "SELECT ENGINE AS mesin FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('produk','pesanan','arsip_produk')");
    if (count($tabel) !== 3 || count(array_filter($tabel, static function ($row) {
        return strcasecmp((string)$row['mesin'], 'InnoDB') === 0;
    })) !== 3) {
        throw new OlshopTokoInput('Pemesanan belum aktif: tabel produk, pesanan, dan arsip_produk harus memakai InnoDB.');
    }
    $db->begin_transaction();
    try {
        $p = olshopQuery($db, 'SELECT harga,stok FROM produk WHERE id_produk=? FOR UPDATE', 'i', [$id])[0] ?? null;
        if (!$p || (int)$p['stok'] < $jumlah) {
            throw new OlshopTokoInput('Stok tidak cukup atau produk sudah tidak tersedia.');
        }
        if (!olshopQuery($db, 'SELECT id FROM `user` WHERE id=?', 'i', [$pembeli])) {
            throw new OlshopTokoInput('Pengguna tidak ditemukan. Pilih pengguna yang masih terdaftar.');
        }
        if (olshopQuery($db, 'SELECT id_produk FROM arsip_produk WHERE id_produk=? FOR UPDATE', 'i', [$id])) {
            throw new OlshopTokoInput('Produk sudah diarsipkan dan tidak dapat dipesan.');
        }
        $harga = (int)$p['harga'];
        if ($harga < 0 || $harga !== $hargaForm) {
            throw new OlshopTokoInput('Harga berubah. Periksa harga terbaru sebelum memesan lagi.');
        }
        if ($harga > intdiv(2147483647, $jumlah)) {
            throw new OlshopTokoInput('Total pesanan melebihi kapasitas database. Kurangi jumlah beli.');
        }
        $total = $harga * $jumlah;
        olshopQuery($db, 'UPDATE produk SET stok=stok-? WHERE id_produk=?', 'ii', [$jumlah, $id]);
        olshopQuery($db, 'INSERT INTO pesanan (id_user,id_produk,jumlah_beli,total_harga,tanggal_pesan)
            VALUES (?,?,?,?,CURRENT_TIMESTAMP)', 'iiii', [$pembeli, $id, $jumlah, $total]);
        $nomor = $db->insert_id;
        $db->commit();
        return 'Pesanan #' . $nomor . ' tersimpan. Total ' . olshopRp($total) . '; stok sudah dikurangi.';
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}
