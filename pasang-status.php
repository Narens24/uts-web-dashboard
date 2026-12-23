<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
$mode=$argv[1] ?? '--cek';
if (!in_array($mode,['--cek','--pasang'],true)) {
    fwrite(STDERR,"Gunakan --cek atau --pasang.\n"); exit(1);
}
$patches=json_decode(<<<'PATCHES'
{
  "kelola-toko.php": [
    [
      "require_once __DIR__ . '/kelola-toko-data.php';",
      "require_once __DIR__ . '/kelola-toko-data.php';\nrequire_once __DIR__ . '/status-pesanan.php';"
    ],
    [
      "session_start(['use_strict_mode'=>1]);",
      "// Pulihkan cookie sesi form setelah pengecekan login admin.\n$idSesiKelola=$_COOKIE[session_name()] ?? '';\nif (is_string($idSesiKelola) && preg_match('/\\A[A-Za-z0-9,-]{22,256}\\z/',$idSesiKelola)) {\n    session_id($idSesiKelola);\n}\nsession_start(['use_strict_mode'=>1,'use_only_cookies'=>1]);"
    ],
    [
      "if ($viewKelola!=='produk' || !is_string($csrf) || !hash_equals($tokenKelola,$csrf)) {",
      "if (!is_string($csrf) || !hash_equals($tokenKelola,$csrf)) {"
    ],
    [
      "        $_SESSION['kelola_info']=olshopKelolaUbah($koneksi,$_POST);",
      "        $_SESSION['kelola_info']=$viewKelola==='pesanan'\n            ? olshopStatusSimpan($koneksi,$_POST)\n            : olshopKelolaUbah($koneksi,$_POST);"
    ],
    [
      "header('Location: kelola-toko.php',true,303);",
      "header('Location: kelola-toko.php'.($viewKelola==='pesanan' ? '?'.http_build_query([\n            'bagian'=>'pesanan','q'=>$qKelola,'p'=>$pKelola\n        ]) : ''),true,303);"
    ],
    [
      "$errKelola='Perubahan tidak bisa disimpan. Cek MySQL dan pemasangan arsip.';",
      "$errKelola='Perubahan tidak bisa disimpan. Periksa MySQL dan pemasangan fitur toko.';"
    ],
    [
      "<th scope=\"col\">Total</th></tr>",
      "<th scope=\"col\">Total</th><th scope=\"col\">Status Pesanan</th></tr>"
    ],
    [
      "<td><?= (int)$o['jumlah_beli'] ?></td><td><?= olshopH(olshopRp($o['total_harga'])) ?></td>",
      "<td><?= (int)$o['jumlah_beli'] ?></td><td><?= olshopH(olshopRp($o['total_harga'])) ?></td>\n<td><strong><?= olshopH(olshopStatusLabel($o['status_pesanan'])) ?></strong>\n<?php $opsiStatus=olshopStatusPilihan($o['status_pesanan']); if ($opsiStatus): ?>\n<form method=\"post\" class=\"kelola-stok\">\n<input type=\"hidden\" name=\"token\" value=\"<?= olshopH($tokenKelola) ?>\">\n<input type=\"hidden\" name=\"id_pesanan\" value=\"<?= (int)$o['id_pesanan'] ?>\">\n<input type=\"hidden\" name=\"status_lama\" value=\"<?= olshopH($o['status_pesanan'] ?? 'lama') ?>\">\n<label>Ubah status #<?= (int)$o['id_pesanan'] ?>\n<select name=\"status_baru\" required><option value=\"\">Pilih status</option>\n<?php foreach ($opsiStatus as $kode): ?><option value=\"<?= olshopH($kode) ?>\"><?= olshopH(olshopStatusLabel($kode)) ?></option><?php endforeach; ?>\n</select></label>\n<button class=\"olshop-btn\" type=\"submit\">Simpan</button>\n</form><?php endif; ?></td>"
    ],
    [
      "<?php if ($barisKelola && $viewKelola==='pesanan'): ?><div class=\"kelola-tabel\">",
      "<?php if ($barisKelola && $viewKelola==='pesanan'): ?><p>Pembatalan hanya mengubah status. Sesuaikan stok secara manual jika barang dikembalikan.</p><div class=\"kelola-tabel\">"
    ]
  ],
  "kelola-toko-data.php": [
    [
      "o.jumlah_beli,o.total_harga,o.tanggal_pesan,",
      "o.jumlah_beli,o.total_harga,o.tanggal_pesan,o.status_pesanan,"
    ]
  ],
  "pelanggan/akun.php": [
    [
      "o.jumlah_beli,o.total_harga,p.nama_produk",
      "o.jumlah_beli,o.total_harga,o.status_pesanan,p.nama_produk"
    ]
  ],
  "pelanggan/index.php": [
    [
      "require_once __DIR__ . '/akun.php';",
      "require_once __DIR__ . '/akun.php';\nrequire_once __DIR__ . '/../status-pesanan.php';"
    ],
    [
      "<th scope=\"col\">Tanggal</th></tr>",
      "<th scope=\"col\">Tanggal</th><th scope=\"col\">Status Pesanan</th></tr>"
    ],
    [
      "<?= olshopH($o['tanggal_pesan'] ?? '–') ?></td></tr>",
      "<?= olshopH($o['tanggal_pesan'] ?? '–') ?></td><td><?= olshopH(olshopStatusLabel($o['status_pesanan'])) ?></td></tr>"
    ]
  ]
}
PATCHES
,true,512,JSON_THROW_ON_ERROR);
try {
    if (!is_file(__DIR__.'/status-pesanan.php')) throw new RuntimeException('Salin status-pesanan.php bersama pasang-status.php.');
    if (!function_exists('token_get_all')) throw new RuntimeException('Ekstensi tokenizer belum tersedia.');
    require_once __DIR__.'/toko-lib.php';
    if (!defined('OLSHOP_ARSIP_AKTIF') || !is_file(__DIR__.'/wajib-admin.php')) {
        throw new RuntimeException('Paket Kelola Toko dan login admin harus terpasang lebih dahulu.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__.'/koneksi.php';
    $col=olshopQuery($koneksi,"SELECT COLUMN_DEFAULT AS awal, IS_NULLABLE AS kosong, CHARACTER_MAXIMUM_LENGTH AS panjang
         FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
           AND TABLE_NAME='pesanan' AND COLUMN_NAME='status_pesanan'")[0] ?? null;
    if (!$col || trim((string)$col['awal'],"'")!=='menunggu' || $col['kosong']!=='YES' || (int)$col['panjang']<20) {
        throw new RuntimeException('Kolom status belum siap. Jalankan PASANG-STATUS-PESANAN.sql di database db_adminlte2.');
    }
    $marker='// OLSHOP-STATUS-V1';
    $lama=$baru=[];
    foreach ($patches as $f=>$edits) {
        $path=__DIR__.'/'.$f;
        if (!is_file($path) || is_link($path)) throw new RuntimeException("File tidak ditemukan: ".$f);
        $raw=file_get_contents($path);
        if ($raw===false) throw new RuntimeException('Gagal membaca '.$f);
        $s=str_replace("\r\n","\n",$raw);
        if (str_contains($s,$marker)) continue;
        if (!str_starts_with($s,'<?php') ||
            ($f==='kelola-toko.php' && !str_contains($s,"'/wajib-admin.php'"))) {
            throw new RuntimeException('Awal file atau penguncian admin berbeda di '.$f.'. Tidak ada file yang diubah.');
        }
        foreach ($edits as [$cari,$ganti]) {
            if (substr_count($s,$cari)!==1) {
                throw new RuntimeException('Bagian kode berbeda di '.$f.'. Tidak ada file yang diubah.');
            }
            $s=str_replace($cari,$ganti,$s);
        }
        $s=substr_replace($s,"\n".$marker,5,0);
        token_get_all($s,TOKEN_PARSE);
        $lama[$f]=$raw;
        $baru[$f]=str_contains($raw,"\r\n") ? str_replace("\n","\r\n",$s) : $s;
    }
    if (!$baru) { echo "Status pesanan sudah terpasang.\n"; exit; }
    echo 'Siap memperbarui: '.implode(', ',array_keys($baru))."\n";
    if ($mode==='--cek') { echo "Pemeriksaan selesai. Tidak ada file yang diubah.\n"; exit; }
    $backup=rtrim(sys_get_temp_dir(),'/\\').DIRECTORY_SEPARATOR.'olshop-status-backup-'.bin2hex(random_bytes(6));
    if (!mkdir($backup,0700)) throw new RuntimeException('Folder cadangan tidak bisa dibuat.');
    foreach ($lama as $f=>$isi) {
        $tujuan=$backup.'/'.$f;
        if (!is_dir(dirname($tujuan)) && !mkdir(dirname($tujuan),0700,true)) throw new RuntimeException('Folder cadangan tidak bisa dibuat.');
        if (file_put_contents($tujuan,$isi,LOCK_EX)!==strlen($isi)) throw new RuntimeException('Cadangan belum lengkap. Tidak ada file proyek yang diubah.');
    }
    echo "Cadangan: ".$backup."\n";
    $diubah=[];
    try {
        foreach ($baru as $f=>$isi) {
            $path=__DIR__.'/'.$f;
            if (file_get_contents($path)!==$lama[$f]) throw new RuntimeException('File sedang diubah: '.$f);
            $diubah[]=$f;
            if (file_put_contents($path,$isi,LOCK_EX)!==strlen($isi)) throw new RuntimeException('Tidak bisa menulis '.$f);
        }
    } catch (Throwable $e) {
        $gagal=[];
        foreach ($diubah as $f) if (file_put_contents(__DIR__.'/'.$f,$lama[$f],LOCK_EX)!==strlen($lama[$f])) $gagal[]=$f;
        if ($gagal) throw new RuntimeException('Pulihkan dari folder cadangan: '.implode(', ',$gagal));
        throw new RuntimeException($e->getMessage().' File yang sempat berubah sudah dipulihkan.');
    }
    echo "Status pesanan terpasang. Buka Kelola Toko > Riwayat Pesanan.\n";
} catch (Throwable $e) {
    fwrite(STDERR,$e->getMessage()."\n"); exit(1);
}
