<?php
require_once __DIR__ . '/wajib-admin.php';
$pesanKeluarAdmin = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? '';
    if (is_string($token) && $olshopAdminAktif['csrf'] !== '' && hash_equals($olshopAdminAktif['csrf'],$token)) {
        olshopAdminSesi(static function () {
            $_SESSION = [];
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'=>time()-3600, 'path'=>$cookie['path'], 'httponly'=>true,
                'secure'=>$cookie['secure'], 'samesite'=>'Strict',
            ]);
            session_destroy();
        });
        header('Location: pelanggan/masuk.php?peran=admin', true, 303);
        exit;
    }
    http_response_code(422);
    $pesanKeluarAdmin = 'Form sudah tidak berlaku, coba lagi.';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Keluar dari Admin</title><link rel="stylesheet" href="pelanggan/pelanggan.css"></head>
<body><main class="wrap"><h1>Keluar dari Admin Toko?</h1>
<?php if ($pesanKeluarAdmin): ?><p role="alert"><?= olshopH($pesanKeluarAdmin) ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="token" value="<?= olshopH($olshopAdminAktif['csrf']) ?>">
<button class="btn">Keluar Admin</button> <a class="btn secondary" href="index.php">Batal</a></form></main></body></html>
