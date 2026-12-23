<?php
if (PHP_SAPI!=='cli') {http_response_code(404); exit;}
$mode=$argv[1] ?? '--cek';
if (!in_array($mode,['--cek','--pasang'],true)) {
    fwrite(STDERR,"Gunakan --cek atau --pasang.\n"); exit(1);
}
function kelolaGanti(string $s,string $dari,string $ke,string $file): string {
    if (substr_count($s,$dari)!==1) throw new RuntimeException('Bagian kode berbeda di '.$file.'. Tidak ada file yang diubah.');
    return str_replace($dari,$ke,$s);
}
try {
    require_once __DIR__.'/kelola-toko-data.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__.'/koneksi.php';
    if (!olshopKelolaMesin($koneksi)) {
        throw new RuntimeException('Pastikan PASANG-ARSIP-PRODUK.sql sudah dijalankan dan tabel produk/pesanan/arsip_produk memakai InnoDB.');
    }
    if (!function_exists('token_get_all')) throw new RuntimeException('PHP CLI belum memiliki ekstensi tokenizer.');
    foreach (['index.php','toko.php','toko-foto-produk.php','wajib-admin.php'] as $wajib) {
        $t = @file_get_contents(__DIR__.'/'.$wajib);
        if ($t===false || ($wajib!=='wajib-admin.php' && strpos($t,'wajib-admin.php')===false)) {
            throw new RuntimeException('Penguncian login admin belum terverifikasi di '.$wajib.'. Tidak ada file yang diubah.');
        }
    }
    // Toko-lib terakhir: mengaktifkan form pengelolaan setelah seluruh pembaca katalog disesuaikan.
    $daftar=['pelanggan/index.php','toko.php','toko-foto-produk.php','toko-laporan-data.php','toko-sidebar.php','toko-lib.php'];
    $lama=$baru=[];
    foreach ($daftar as $f) {
        $path=__DIR__.'/'.$f;
        if (!is_file($path) || is_link($path)) throw new RuntimeException('File proyek tidak ditemukan: '.$f);
        $raw=file_get_contents($path);
        if ($raw===false) throw new RuntimeException('File tidak bisa dibaca: '.$f);
        $s=str_replace("\r\n","\n",$raw);
        if (strpos($s,'OLSHOP-KELOLA-V1')!==false) continue;
        $ganti=static fn($s,$a,$b)=>kelolaGanti($s,$a,$b,$f);
        if ($f==='pelanggan/index.php') {
            $s=$ganti($s,'WHERE LOCATE(?,p.nama_produk)>0 ORDER BY p.id_produk', 'WHERE LOCATE(?,p.nama_produk)>0
            AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=p.id_produk)
            ORDER BY p.id_produk');
            $s=$ganti($s,'SELECT id_produk,nama_produk,harga,stok FROM produk WHERE id_produk=?',
              'SELECT id_produk,nama_produk,harga,stok FROM produk WHERE id_produk=?
               AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)');
        } elseif ($f==='toko.php') {
            $s=$ganti($s,'        if (!$produkToko) {', <<<'PATCH'
        if ($viewToko === 'pesan' && $produkToko &&
            olshopQuery($koneksi, 'SELECT id_produk FROM arsip_produk WHERE id_produk=?', 'i', [$idToko])) {
            $produkToko = null;
        }
        if (!$produkToko) {
PATCH
            );
        } elseif ($f==='toko-foto-produk.php') {
            $s=$ganti($s,'$daftarFotoToko = [];', <<<'PATCH'
$daftarFotoToko = [];
$kelolaFotoDipilih = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT,
    ['options'=>['min_range'=>1,'max_range'=>2147483647]]) ?: 0;
PATCH
            );
            $s=$ganti($s, <<<'PATCH'
<option value="<?= (int)$p['id_produk'] ?>">
PATCH
            , <<<'PATCH'
<option value="<?= (int)$p['id_produk'] ?>"<?= (int)$p['id_produk'] === $kelolaFotoDipilih ? ' selected' : '' ?>>
PATCH
            );
        } elseif ($f==='toko-laporan-data.php') {
            $s=$ganti($s,"SELECT COUNT(*) AS total FROM produk WHERE stok <= 5",
                "SELECT COUNT(*) AS total FROM produk WHERE stok <= 5
                 AND NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)");
            $s=$ganti($s,"FROM produk WHERE stok <= 5 ORDER BY stok ASC,id_produk DESC LIMIT 10",
                "FROM produk WHERE stok <= 5 AND NOT EXISTS
                (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=produk.id_produk)
                 ORDER BY stok ASC,id_produk DESC LIMIT 10");
        } elseif ($f==='toko-sidebar.php') {
            $s=$ganti($s,'</ul>', <<<'PATCH'
<!-- OLSHOP-KELOLA-V1 -->
        <li class="nav-item"><a href="kelola-toko.php" class="nav-link"><p>Kelola Toko</p></a></li>
        </ul>
PATCH
            );
        } else {
            $s=$ganti($s,"          ORDER BY p.id_produk DESC LIMIT ? OFFSET ?", "          WHERE NOT EXISTS (SELECT 1 FROM arsip_produk AS a WHERE a.id_produk=p.id_produk)
          ORDER BY p.id_produk DESC LIMIT ? OFFSET ?");
            $s=$ganti($s,"TABLE_NAME IN ('produk','pesanan')","TABLE_NAME IN ('produk','pesanan','arsip_produk')");
            $s=$ganti($s,'count($tabel) !== 2','count($tabel) !== 3');
            $s=$ganti($s,'})) !== 2)', '})) !== 3)');
            $s=$ganti($s,'tabel produk dan pesanan harus memakai InnoDB','tabel produk, pesanan, dan arsip_produk harus memakai InnoDB');
            $s=$ganti($s, <<<'PATCH'
        $harga = (int)$p['harga'];
PATCH
            , <<<'PATCH'
        if (olshopQuery($db, 'SELECT id_produk FROM arsip_produk WHERE id_produk=? FOR UPDATE', 'i', [$id])) {
            throw new OlshopTokoInput('Produk sudah diarsipkan dan tidak dapat dipesan.');
        }
        $harga = (int)$p['harga'];
PATCH
            );
        }
        if ($f!=='toko-sidebar.php') {
            $penanda=$f==='toko-lib.php' ? "define('OLSHOP_ARSIP_AKTIF', true);\n" : '';
            if (strncmp($s,'<?php',5)!==0) throw new RuntimeException('Awal file berbeda: '.$f);
            $s=substr_replace($s,"\n// OLSHOP-KELOLA-V1\n".$penanda,5,0);
        }
        if (strpos($raw,"\r\n")!==false) $s=str_replace("\n","\r\n",$s);
        try {token_get_all($s,TOKEN_PARSE);}
        catch (Throwable $e) {throw new RuntimeException('Susunan PHP berubah di '.$f.'. Tidak ada file yang diubah.');}
        $lama[$f]=$raw; $baru[$f]=$s;
    }
    if (!$baru) {echo "Kelola Toko sudah terpasang.\n"; exit;}
    echo "Siap memperbarui: ".implode(', ',array_keys($baru))."\n";
    if ($mode==='--cek') {echo "Pemeriksaan selesai. Tidak ada file yang diubah.\n"; exit;}
    $backup=rtrim(sys_get_temp_dir(),'/\\').DIRECTORY_SEPARATOR.'olshop-kelola-backup-'.bin2hex(random_bytes(6));
    if (!mkdir($backup,0700)) throw new RuntimeException('Tidak bisa membuat folder cadangan.');
    echo "Cadangan file lama: ".$backup."\n";
    foreach ($lama as $f=>$data) {
        $dir=dirname($backup.'/'.$f);
        if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Gagal membuat folder cadangan.');
        if (file_put_contents($backup.'/'.$f,$data,LOCK_EX)!==strlen($data)) throw new RuntimeException('Isi cadangan tidak lengkap.');
    }
    $touched=[];
    try {
        foreach ($baru as $f=>$data) {
            if (file_get_contents(__DIR__.'/'.$f)!==$lama[$f]) throw new RuntimeException('File sedang berubah: '.$f);
            $touched[]=$f;
            if (file_put_contents(__DIR__.'/'.$f,$data,LOCK_EX)!==strlen($data)) throw new RuntimeException('Penulisan gagal: '.$f);
        }
    } catch (Throwable $e) {
        $gagal=[];
        foreach ($touched as $f) {
            if (file_put_contents(__DIR__.'/'.$f,$lama[$f],LOCK_EX)!==strlen($lama[$f])) $gagal[]=$f;
        }
        if ($gagal) throw new RuntimeException('Perlu pemulihan manual dari cadangan: '.implode(', ',$gagal));
        throw new RuntimeException('Gagal memasang; file yang sempat berubah sudah dipulihkan.');
    }
    echo "Kelola Toko terpasang. Buka http://localhost/admin-olshop/kelola-toko.php\n";
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\n"); exit(1);
}
