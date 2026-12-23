<?php
require_once __DIR__ . '/toko-lib.php';

function olshopAdminNama($nama): string {
    $nama = is_string($nama) ? strtolower(trim($nama)) : '';
    if (!preg_match('/\A[a-z0-9][a-z0-9_.-]{2,49}\z/', $nama)) {
        throw new OlshopTokoInput('Nama admin harus 3–50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.');
    }
    return $nama;
}
function olshopAdminValidasi(mysqli $db, $nama, $password): int {
    $nama = olshopAdminNama($nama);
    if (!is_string($password) || strlen($password) > 72 || strpos($password, "\0") !== false) {
        throw new OlshopTokoInput('Nama akun atau kata sandi tidak cocok.');
    }
    $row = olshopQuery($db, 'SELECT id_admin,password_hash FROM akun_admin_olshop WHERE username=? AND aktif=1','s',[$nama])[0] ?? null;
    if (!$row || !password_verify($password, $row['password_hash'])) {
        throw new OlshopTokoInput('Nama akun atau kata sandi tidak cocok.');
    }
    return (int)$row['id_admin'];
}
function olshopAdminCookiePath(): string {
    $path = str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    if (basename($path) === 'pelanggan') {
        $path = dirname($path);
    }
    return rtrim($path,'/') . '/';
}
function olshopAdminSesi(callable $operasi, bool $bolehBuat = false) {
    $nama = 'OlshopAdminAkses';
    if (!$bolehBuat && !isset($_COOKIE[$nama])) {
        return null;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Sesi lain masih aktif.');
    }
    $namaAwal = session_name();
    $idAwal = session_id();
    $cookieAwal = session_get_cookie_params();
    $batasCacheAwal = session_cache_limiter();
    $modeKetatAwal = ini_get('session.use_strict_mode');
    $cookieSajaAwal = ini_get('session.use_only_cookies');
    $dataAwal = $_SESSION ?? null;
    try {
        session_name($nama);
        $cookieAdmin = $_COOKIE[$nama] ?? '';
        session_id(is_string($cookieAdmin) && preg_match('/\A[A-Za-z0-9,-]{22,256}\z/', $cookieAdmin) ? $cookieAdmin : '');
        session_set_cookie_params([
            'path'=>olshopAdminCookiePath(), 'httponly'=>true, 'samesite'=>'Strict',
            'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        if (!session_start(['use_strict_mode'=>1,'use_only_cookies'=>1,'cache_limiter'=>''])) {
            throw new RuntimeException('Sesi admin tidak bisa dimulai.');
        }
        return $operasi();
    } finally {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session_name($namaAwal);
        session_id($idAwal);
        session_set_cookie_params($cookieAwal);
        session_cache_limiter($batasCacheAwal);
        ini_set('session.use_strict_mode', (string)$modeKetatAwal);
        ini_set('session.use_only_cookies', (string)$cookieSajaAwal);
        if ($dataAwal === null) unset($_SESSION); else $_SESSION = $dataAwal;
    }
}
function olshopAdminBuka(int $id): void {
    olshopAdminSesi(static function () use ($id) {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Sesi admin tidak bisa diperbarui.');
        }
        $_SESSION = ['id_admin'=>$id, 'csrf_keluar'=>bin2hex(random_bytes(32))];
    }, true);
}
function olshopAdminBaca(): ?array {
    return olshopAdminSesi(static function () {
        $id = (int)($_SESSION['id_admin'] ?? 0);
        return $id > 0 ? ['id'=>$id, 'csrf'=>(string)($_SESSION['csrf_keluar'] ?? '')] : null;
    });
}
