<?php
// OLSHOP-LOGIN-ADMIN
require_once __DIR__ . '/wajib-admin.php';

// Halaman data untuk proyek localhost. Akses publik memerlukan login admin.
$ipAdmin = $_SERVER['REMOTE_ADDR'] ?? '';
$hostAdmin = $_SERVER['HTTP_HOST'] ?? '';
if (!in_array($ipAdmin, ['127.0.0.1', '::1'], true)
    || !preg_match('/\A(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?\z/i', $hostAdmin)) {
    http_response_code(403);
    exit('Halaman admin ini hanya tersedia dari localhost.');
}

$daftarAdmin = [
    'produk' => [
        'judul' => 'Produk',
        'kolom' => ['ID Produk', 'Nama Produk', 'Kategori', 'Harga', 'Stok'],
        'rupiah' => [3],
        'sql' => "SELECT p.id_produk, p.nama_produk, COALESCE(k.nama_kategori, 'Tanpa kategori'), p.harga, p.stok
                  FROM produk AS p LEFT JOIN kategori AS k ON k.id_kategori = p.id_kategori
                  ORDER BY p.id_produk DESC",
    ],
    'kategori' => [
        'judul' => 'Kategori',
        'kolom' => ['ID Kategori', 'Nama Kategori'],
        'rupiah' => [],
        'sql' => 'SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori DESC',
    ],
    'pesanan' => [
        'judul' => 'Pesanan',
        'kolom' => ['ID Pesanan', 'ID Pengguna', 'ID Produk', 'Jumlah Beli', 'Total Harga', 'Tanggal Pesan'],
        'rupiah' => [4],
        'sql' => 'SELECT id_pesanan, id_user, id_produk, jumlah_beli, total_harga, tanggal_pesan
                  FROM pesanan ORDER BY id_pesanan DESC',
    ],
    'pengguna' => [
        'judul' => 'Pengguna',
        'kolom' => ['ID Pengguna', 'Nama'],
        'rupiah' => [],
        'sql' => 'SELECT id, nama FROM `user` ORDER BY id DESC',
    ],
];

if (!isset($menuDataAdmin, $daftarAdmin[$menuDataAdmin])) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

$pilihanAdmin = $daftarAdmin[$menuDataAdmin];
$nomorAdmin = filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 1000000],
]) ?: 1;
$perHalamanAdmin = 50;
$offsetAdmin = ($nomorAdmin - 1) * $perHalamanAdmin;
$lanjutAdmin = false;
$barisAdmin = [];
$pesanAdmin = '';

try {
    require_once __DIR__ . '/koneksi.php';
    if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
        throw new RuntimeException('Koneksi MySQL tidak tersedia.');
    }
    if (!$koneksi->set_charset('utf8mb4')) {
        throw new RuntimeException('Gagal mengatur encoding koneksi.');
    }
    // Query berasal dari daftar tetap; offset selalu berupa bilangan bulat.
    $hasilAdmin = $koneksi->query($pilihanAdmin['sql'] . ' LIMIT 51 OFFSET ' . $offsetAdmin);
    if ($hasilAdmin === false) {
        throw new RuntimeException('Query daftar gagal.');
    }
    while ($selAdmin = $hasilAdmin->fetch_row()) {
        $barisAdmin[] = $selAdmin;
    }
    $hasilAdmin->free();
    $lanjutAdmin = count($barisAdmin) > $perHalamanAdmin && $nomorAdmin < 1000000;
    $barisAdmin = array_slice($barisAdmin, 0, $perHalamanAdmin);
} catch (Exception $masalahAdmin) {
    http_response_code(500);
    $pesanAdmin = 'Data belum bisa ditampilkan. Pastikan MySQL aktif dan koneksi.php mengarah ke db_adminlte2.';
}

if ($pesanAdmin === '' && is_file(__DIR__ . '/aktivitas.php')) {
    try {
        // Pakai pencatat yang sudah ada. Tidak mengubah rumus Bounce Rate.
        require_once __DIR__ . '/aktivitas.php';
    } catch (Exception $masalahLogAdmin) {
        error_log('AdminLTE: pencatatan aktivitas gagal pada ' . $menuDataAdmin);
    }
}

function adminDataHtml($nilai) {
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$cssAdmin = null;
foreach (['css/adminlte.css', 'css/adminlte.min.css', 'dist/css/adminlte.css', 'dist/css/adminlte.min.css'] as $pathAdmin) {
    if (is_file(__DIR__ . '/' . $pathAdmin)) {
        $cssAdmin = $pathAdmin;
        break;
    }
}
?>
<!doctype html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= adminDataHtml($pilihanAdmin['judul']) ?> | AdminLTE</title>
  <?php if ($cssAdmin !== null): ?>
    <link rel="stylesheet" href="<?= adminDataHtml($cssAdmin) ?>">
  <?php endif; ?>
  <style>
    body { margin:0; background:#212529; color:#f1f3f5; font-family:system-ui,sans-serif; }
    main { width:min(1080px,calc(100% - 32px)); margin:32px auto; }
    nav { display:flex; flex-wrap:wrap; gap:10px; margin:14px 0 22px; }
    nav a { color:#f1f3f5; padding:8px 13px; border:1px solid #6c757d; border-radius:6px; text-decoration:none; }
    nav a:hover, nav a[aria-current="page"] { background:#0d6efd; color:#fff; }
    .data-card { border:1px solid #495057; border-radius:8px; padding:16px; background:#2b3035; }
    .data-scroll { overflow:auto; }
    table { border-collapse:collapse; width:100%; }
    th, td { padding:10px; text-align:left; border-bottom:1px solid #495057; }
  </style>
</head>
<body>
<main>
  <h1><?= adminDataHtml($pilihanAdmin['judul']) ?></h1>
  <nav aria-label="Menu admin">
    <a href="index.php">Dashboard</a>
    <?php foreach ($daftarAdmin as $kunciAdmin => $tautanAdmin): ?>
      <a href="<?= adminDataHtml($kunciAdmin) ?>.php"<?= $kunciAdmin === $menuDataAdmin ? ' aria-current="page"' : '' ?>><?= adminDataHtml($tautanAdmin['judul']) ?></a>
    <?php endforeach; ?>
  </nav>
  <section class="data-card">
    <?php if ($pesanAdmin !== ''): ?>
      <p role="alert"><?= adminDataHtml($pesanAdmin) ?></p>
    <?php elseif (!$barisAdmin): ?>
      <p>Tidak ada data untuk ditampilkan pada halaman ini.</p>
    <?php else: ?>
      <div class="data-scroll">
        <table>
          <thead><tr>
            <?php foreach ($pilihanAdmin['kolom'] as $judulKolomAdmin): ?>
              <th scope="col"><?= adminDataHtml($judulKolomAdmin) ?></th>
            <?php endforeach; ?>
          </tr></thead>
          <tbody>
            <?php foreach ($barisAdmin as $dataAdmin): ?>
              <tr>
                <?php foreach ($dataAdmin as $iAdmin => $nilaiAdmin): ?>
                  <td><?= adminDataHtml($nilaiAdmin === null ? '–' : (in_array($iAdmin, $pilihanAdmin['rupiah'], true) ? 'Rp ' . number_format((float) $nilaiAdmin, 0, ',', '.') : $nilaiAdmin)) ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
  <?php if ($pesanAdmin === '' && ($nomorAdmin > 1 || $lanjutAdmin)): ?>
    <nav aria-label="Navigasi daftar">
      <?php if ($nomorAdmin > 1): ?><a href="?p=<?= $nomorAdmin - 1 ?>">Sebelumnya</a><?php endif; ?>
      <?php if ($lanjutAdmin): ?><a href="?p=<?= $nomorAdmin + 1 ?>">Berikutnya</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</main>
</body>
</html>
