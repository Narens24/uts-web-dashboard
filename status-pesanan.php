<?php
function olshopStatusDaftar(): array {
    return [
        'menunggu'=>'Menunggu diproses',
        'diproses'=>'Diproses',
        'dikirim'=>'Dikirim',
        'selesai'=>'Selesai',
        'dibatalkan'=>'Dibatalkan',
    ];
}
function olshopStatusLabel($kode): string {
    if ($kode === null) return 'Belum dicatat';
    return is_string($kode) ? (olshopStatusDaftar()[$kode] ?? 'Tidak diketahui') : 'Tidak diketahui';
}
function olshopStatusPilihan($kode): array {
    $alur=[
        'lama'=>['menunggu','diproses','dikirim','selesai','dibatalkan'],
        'menunggu'=>['diproses','dibatalkan'],
        'diproses'=>['dikirim','dibatalkan'],
        'dikirim'=>['selesai'],
        'selesai'=>[],
        'dibatalkan'=>[],
    ];
    $kode=$kode ?? 'lama';
    return is_string($kode) ? ($alur[$kode] ?? []) : [];
}
// Dipanggil hanya setelah wajib-admin.php dan pemeriksaan token form.
function olshopStatusSimpan(mysqli $db, array $form): string {
    $id=olshopAngka($form,'id_pesanan',1,2147483647);
    $lama=$form['status_lama'] ?? '';
    $baru=$form['status_baru'] ?? '';
    if (!is_string($lama) || !is_string($baru) || !in_array($baru,olshopStatusPilihan($lama),true)) {
        throw new OlshopTokoInput('Perubahan status tidak sesuai alur pesanan.');
    }
    try {
        $st=$db->prepare("UPDATE pesanan SET status_pesanan=? WHERE id_pesanan=?
            AND COALESCE(status_pesanan,'lama')=?");
        $st->bind_param('sis',$baru,$id,$lama);
        $st->execute();
        $berubah=$st->affected_rows;
    } finally {
        if (isset($st)) $st->close();
    }
    if ($berubah!==1) throw new OlshopTokoInput('Status sudah berubah atau pesanan tidak ditemukan. Muat ulang halaman.');
    return 'Pesanan #'.$id.' sekarang berstatus '.olshopStatusLabel($baru).'.'
        .($baru==='dibatalkan' ? ' Stok tidak dikembalikan otomatis.' : '');
}
