<?php
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
require_once __DIR__ . '/akses-admin.php';
function jawabAdminCli(string $label): string {
    fwrite(STDOUT,$label);
    $baris = fgets(STDIN);
    if ($baris === false) throw new RuntimeException('Masukan dibatalkan.');
    return rtrim($baris,"\r\n");
}
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/koneksi.php';
    $koneksi->set_charset('utf8mb4');
    // Verifikasi tabel sebelum meminta kata sandi.
    olshopQuery($koneksi, 'SELECT id_admin FROM akun_admin_olshop LIMIT 1');
    $nama = olshopAdminNama(jawabAdminCli('Buat username admin baru: '));
    if (olshopQuery($koneksi, 'SELECT id_admin FROM akun_admin_olshop WHERE username=?','s',[$nama])) {
        throw new OlshopTokoInput('Username admin sudah ada. Tidak ada akun yang diubah.');
    }
    fwrite(STDOUT,"Kata sandi akan terlihat saat diketik di terminal lokal. Jangan gunakan layar bersama.\n");
    $pw = jawabAdminCli('Buat kata sandi admin (min. 12, maks. 72 byte): ');
    if (strlen($pw)<12 || strlen($pw)>72 || strpos($pw,"\0") !== false) {
        throw new OlshopTokoInput('Panjang atau format kata sandi tidak valid.');
    }
    if ($pw !== jawabAdminCli('Ketik ulang kata sandi admin: ')) {
        throw new OlshopTokoInput('Kata sandi tidak sama. Akun tidak dibuat.');
    }
    $hash = password_hash($pw,PASSWORD_DEFAULT);
    unset($pw);
    olshopQuery($koneksi,'INSERT INTO akun_admin_olshop (username,password_hash) VALUES (?,?)','ss',[$nama,$hash]);
    fwrite(STDOUT,"Akun admin dibuat. Username: " . $nama . "\n");
} catch (OlshopTokoInput $e) {
    fwrite(STDERR,$e->getMessage()."\n"); exit(1);
} catch (Throwable $e) {
    fwrite(STDERR,"Akun belum dibuat. Cek MySQL, tabel akun_admin_olshop dan koneksi.php.\n"); exit(1);
}
