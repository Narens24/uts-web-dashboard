<?php
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
$root = __DIR__;
$mode = $argv[1] ?? '--cek';
if (!in_array($mode,['--cek','--pasang'],true)) {
    fwrite(STDERR,"Gunakan php pasang-login.php --cek atau --pasang.\n");
    exit(1);
}
try {
    require_once $root . '/akses-admin.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once $root . '/koneksi.php';
    if (!olshopQuery($koneksi,'SELECT id_admin FROM akun_admin_olshop WHERE aktif=1 LIMIT 1')) {
        throw new RuntimeException('Buat akun admin terlebih dahulu sebelum mengunci dashboard.');
    }
    $wajib = ['index.php','toko.php','toko-foto-produk.php','produk.php','kategori.php',
              'pesanan.php','pengguna.php','toko-laporan.php','halaman-data-admin.php'];
    $asli = $revisi = [];
    foreach ($wajib as $nama) {
        $path = $root . '/' . $nama;
        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException('File proyek wajib tidak ditemukan: ' . $nama);
        }
        $s = file_get_contents($path);
        if ($s === false || !preg_match('/\A<\?php\b/',$s)) {
            throw new RuntimeException('Awal file berbeda. Belum ada perubahan: ' . $nama);
        }
        if (strpos($s,'// OLSHOP-LOGIN-ADMIN') !== false) continue;
        $nl = strpos($s,"\r\n") !== false ? "\r\n" : "\n";
        $s2 = substr_replace($s,$nl . '// OLSHOP-LOGIN-ADMIN' . $nl .
            "require_once __DIR__ . '/wajib-admin.php';" . $nl,5,0);
        $asli[$nama]=$s; $revisi[$nama]=$s2;
    }
    $nama = 'pelanggan/index.php';
    $s = is_file($root.'/'.$nama) && !is_link($root.'/'.$nama) ? file_get_contents($root.'/'.$nama) : false;
    if ($s === false) throw new RuntimeException('File pelanggan/index.php belum ditemukan.');
    if (strpos($s,'// OLSHOP-LOGIN-PELANGGAN') === false) {
        if (!preg_match('/^\$idLanjut = filter_input[^\r\n]+;\r?$/m',$s,$m,PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException('Bagian login pelanggan berbeda. Tidak ada file yang diubah.');
        }
        $nl = strpos($s,"\r\n") !== false ? "\r\n" : "\n";
        $patch = implode($nl,[
            '', '// OLSHOP-LOGIN-PELANGGAN',
            'if ($halamanPelanggan === \'masuk\') {',
            '    header(\'Location: masuk.php\' . ($idLanjut ? \'?produk=\' . $idLanjut : \'\'), true, 303);',
            '    exit;', '}',
        ]);
        $offset = $m[0][1]+strlen(rtrim($m[0][0],"\r"));
        $asli[$nama]=$s; $revisi[$nama]=substr_replace($s,$patch,$offset,0);
    }
    $nama='toko-sidebar.php';
    $s = is_file($root.'/'.$nama) && !is_link($root.'/'.$nama) ? file_get_contents($root.'/'.$nama) : false;
    if ($s !== false && strpos($s,'aria-label="Menu admin toko"') !== false && strpos($s,'href="keluar-admin.php"') === false) {
        $pos = strpos($s,'</ul>');
        if ($pos !== false) {
            $nl = strpos($s,"\r\n") !== false ? "\r\n" : "\n";
            $asli[$nama]=$s;
            $revisi[$nama]=substr_replace($s, '<li class="nav-item"><a href="keluar-admin.php" class="nav-link"><p>Keluar Admin</p></a></li>'.$nl.'      ', $pos, 0);
        }
    }
    if (!function_exists('token_get_all')) {
        throw new RuntimeException('PHP CLI belum memiliki ekstensi tokenizer. Tidak ada file yang diubah.');
    }
    foreach ($revisi as $nama=>$s2) {
        try { token_get_all($s2,TOKEN_PARSE); }
        catch (Throwable $e) { throw new RuntimeException('Susunan PHP tidak cocok: '.$nama.'. Tidak ada file yang diubah.'); }
    }
    if (!$revisi) {echo "Login sudah terpasang. Tidak ada perubahan.\n"; exit;}
    echo "File yang siap dipasang: " . implode(', ',array_keys($revisi)) . "\n";
    if ($mode === '--cek') {echo "Pemeriksaan selesai. Tidak ada file yang diubah.\n"; exit;}
    $backup = rtrim(sys_get_temp_dir(),'/\\') . DIRECTORY_SEPARATOR . 'olshop-login-backup-' . bin2hex(random_bytes(6));
    if (!mkdir($backup,0700)) throw new RuntimeException('Tidak bisa membuat folder cadangan.');
    echo "Cadangan file lama: " . $backup . "\n";
    foreach ($asli as $nama=>$s) {
        $folder=dirname($backup.'/'.$nama);
        if (!is_dir($folder) && !mkdir($folder,0700,true)) throw new RuntimeException('Cadangan tidak bisa dibuat.');
        if (file_put_contents($backup.'/'.$nama,$s,LOCK_EX)!==strlen($s)) throw new RuntimeException('Cadangan tidak lengkap, pemasangan dibatalkan.');
    }
    $tersentuh=[];
    try {
        foreach ($revisi as $nama=>$s2) {
            if (file_get_contents($root.'/'.$nama)!==$asli[$nama]) throw new RuntimeException('File berubah saat diproses: '.$nama);
            $tersentuh[]=$nama;
            if (file_put_contents($root.'/'.$nama,$s2,LOCK_EX)!==strlen($s2)) throw new RuntimeException('Gagal menulis '.$nama);
        }
    } catch (Throwable $e) {
        $gagal=[];
        foreach ($tersentuh as $nama) {
            if (file_put_contents($root.'/'.$nama,$asli[$nama],LOCK_EX)!==strlen($asli[$nama])) $gagal[]=$nama;
        }
        if ($gagal) throw new RuntimeException('Pulihkan manual dari folder cadangan: '.implode(', ',$gagal));
        throw new RuntimeException('Pemasangan gagal; file lama dipulihkan dari cadangan.');
    }
    echo "Login terpasang. Buka http://localhost/admin-olshop/pelanggan/masuk.php\n";
} catch (mysqli_sql_exception $e) {
    fwrite(STDERR,"MySQL atau tabel admin belum siap; belum ada perubahan.\n"); exit(1);
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\n"); exit(1);
}
