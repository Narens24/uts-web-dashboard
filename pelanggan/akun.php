<?php
// OLSHOP-STATUS-V1
// Fungsi akun pelanggan. Tidak mengubah sesi admin.
function pelangganEmail($raw): string {
    $email = is_string($raw) ? strtolower(trim($raw)) : '';
    if (strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new OlshopTokoInput('Masukkan alamat email yang valid (maksimal 100 karakter).');
    }
    return $email;
}
function pelangganDaftar(mysqli $db, array $post): int {
    $nama = olshopTeks($post, 'nama', 100);
    $email = pelangganEmail($post['email'] ?? null);
    $password = $post['password'] ?? null;
    if (!is_string($password) || strlen($password) < 10 || strlen($password) > 72
        || strpos($password, "\0") !== false) {
        throw new OlshopTokoInput('Gunakan kata sandi minimal 10 karakter dan maksimal 72 byte, tanpa karakter NUL.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $mesin = olshopQuery($db, "SELECT COUNT(*) AS jumlah FROM information_schema.TABLES
       WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('user','akun_pelanggan') AND ENGINE='InnoDB'");
    if ((int)($mesin[0]['jumlah'] ?? 0) !== 2) {
        throw new OlshopTokoInput('Pendaftaran belum siap. Jalankan PASANG-DATABASE.sql dan pastikan tabel user memakai InnoDB.');
    }
    $db->begin_transaction();
    try {
        // Jangan pernah mengubah akun lama menjadi akun login hanya karena emailnya cocok.
        if (olshopQuery($db, 'SELECT id FROM `user` WHERE LOWER(email)=? LIMIT 1', 's', [$email])) {
            throw new OlshopTokoInput('Email itu sudah tercatat. Jika belum punya akun login, gunakan email baru khusus untuk pengujian.');
        }
        olshopQuery($db, 'INSERT INTO `user` (nama,email) VALUES (?,?)', 'ss', [$nama,$email]);
        $id = (int)$db->insert_id;
        if ($id < 1) {
            throw new RuntimeException('ID pengguna baru tidak tersedia.');
        }
        olshopQuery($db, 'INSERT INTO akun_pelanggan (id_user,email_login,password_hash) VALUES (?,?,?)',
            'iss', [$id,$email,$hash]);
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        $db->rollback();
        if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
            throw new OlshopTokoInput('Email sudah tercatat. Coba masuk atau gunakan email lain.');
        }
        throw $e;
    }
}
function pelangganMasuk(mysqli $db, array $post): int {
    $email = pelangganEmail($post['email'] ?? null);
    $pw = $post['password'] ?? null;
    if (!is_string($pw) || strlen($pw) > 72 || strpos($pw, "\0") !== false) {
        throw new OlshopTokoInput('Email atau kata sandi tidak cocok.');
    }
    $akun = olshopQuery($db, 'SELECT a.id_user,a.password_hash
        FROM akun_pelanggan AS a INNER JOIN `user` AS u ON u.id=a.id_user
        WHERE a.email_login=?', 's', [$email])[0] ?? null;
    if (!$akun || !password_verify($pw, $akun['password_hash'])) {
        throw new OlshopTokoInput('Email atau kata sandi tidak cocok.');
    }
    return (int)$akun['id_user'];
}
function pelangganAkun(mysqli $db, int $id): ?array {
    return olshopQuery($db, 'SELECT u.id,u.nama,a.email_login
        FROM akun_pelanggan AS a INNER JOIN `user` AS u ON u.id=a.id_user
        WHERE a.id_user=?','i',[$id])[0] ?? null;
}
function pelangganRiwayat(mysqli $db, int $id, int $offset): array {
    return olshopQuery($db, 'SELECT o.id_pesanan,o.tanggal_pesan,o.jumlah_beli,o.total_harga,o.status_pesanan,p.nama_produk
        FROM pesanan AS o LEFT JOIN produk AS p ON p.id_produk=o.id_produk
        WHERE o.id_user=? ORDER BY o.tanggal_pesan DESC,o.id_pesanan DESC LIMIT 16 OFFSET ?','ii',[$id,$offset]);
}
function pelangganTautanMasuk(int $produk = 0): string {
    return 'index.php?halaman=masuk' . ($produk > 0 ? '&produk=' . $produk : '');
}
function pelangganBukaSesi(int $id): void {
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Sesi pelanggan tidak bisa diperbarui.');
    }
    $_SESSION = ['pelanggan_id' => $id, 'pelanggan_csrf' => bin2hex(random_bytes(32))];
}
