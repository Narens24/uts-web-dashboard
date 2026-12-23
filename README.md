# Admin Olshop — Sistem Informasi Penjualan Berbasis Web
# UTS dan UAS Pemrograman Web - Dashboard Database AdminLTE v4 [Narendra ilham akbar (2522105026) dan Selvia nur laela salim (2522105087)]

Aplikasi pengelolaan toko online berbasis **PHP, MySQL, dan AdminLTE v4**. Sistem ini menyediakan satu halaman login untuk dua peran, yaitu admin toko dan pelanggan. Admin dapat mengelola produk, persediaan, pesanan, serta laporan penjualan, sedangkan pelanggan dapat melihat katalog, melakukan pemesanan, dan memantau status pesanan.

Proyek ini dikembangkan sebagai tugas perkuliahan Program Studi Teknik Informatika.

**Pengembang:** Narendra Ilham Akbar

## Fitur Utama

| Admin Toko | Pelanggan |
| --- | --- |
| Dashboard statistik toko | Registrasi dan login |
| Tambah dan edit produk serta kategori | Katalog produk dengan foto, harga, dan stok |
| Unggah atau ubah foto produk | Pencarian produk |
| Tambah dan kurangi stok | Pemesanan dengan pilihan jumlah barang |
| Arsip dan aktifkan kembali produk | Riwayat pesanan milik pelanggan |
| Kelola riwayat dan status pesanan | Pemantauan status pesanan |
| Laporan penjualan 7 dan 30 hari | Logout |
| Cetak laporan atau simpan sebagai PDF | |

Dashboard menampilkan ringkasan aktivitas pengunjung, bounce rate, jumlah pengguna, produk, kategori, pesanan, dan nilai pesanan. Ringkasan penjualan juga dilengkapi dengan grafik harian, transaksi terbaru, serta informasi stok rendah.

## Teknologi

- **PHP 8.x** — logika aplikasi dan pemrosesan data.
- **MySQL/MariaDB** — penyimpanan data.
- **AdminLTE v4 dan Bootstrap** — antarmuka dashboard admin.
- **HTML, CSS, JavaScript** — antarmuka aplikasi dan fungsi cetak.
- **XAMPP (Apache dan MySQL)** — server pengembangan lokal.
- **phpMyAdmin** — pengelolaan database.

## Struktur Proyek

Berikut file dan folder utama (bukan daftar seluruh file):

```text
admin-olshop/
├── index.php                  # Dashboard admin
├── koneksi.php                # Koneksi database
├── aktivitas.php              # Pencatatan aktivitas
├── akses-admin.php            # Logika autentikasi admin
├── wajib-admin.php            # Pemeriksaan akses admin
├── buat-admin.php             # Pembuatan akun admin melalui CLI
├── keluar-admin.php           # Logout admin
├── produk.php                 # Data produk
├── kategori.php               # Data kategori
├── pengguna.php               # Data pengguna
├── pesanan.php                # Daftar pesanan
├── toko.php                   # Katalog dan formulir admin
├── toko-lib.php               # Fungsi bersama dan transaksi
├── toko-foto-produk.php       # Pengelolaan foto produk
├── kelola-toko.php            # Kelola produk, stok, dan pesanan
├── kelola-toko-data.php       # Logika pengelolaan toko
├── status-pesanan.php         # Alur perubahan status pesanan
├── toko-laporan.php           # Laporan penjualan
├── toko-laporan-data.php      # Agregasi laporan
├── toko-laporan-cetak.php     # Halaman cetak / PDF
├── toko-laporan-cetak.css     # Tata letak cetak
├── pelanggan/
│   ├── index.php              # Katalog dan pesanan pelanggan
│   ├── masuk.php              # Login admin dan pelanggan
│   ├── akun.php               # Akun pelanggan
│   ├── foto.php               # Penayangan foto produk
│   └── pelanggan.css          # Tampilan pelanggan
└── README.md
```

## Database

Nama database: `db_adminlte2`.

| Tabel | Keterangan |
| --- | --- |
| `user` | Data identitas pengguna |
| `kategori` | Kategori produk |
| `produk` | Nama, kategori, harga, dan stok barang |
| `pesanan` | Data transaksi, jumlah, total harga, tanggal, dan status |
| `aktivitas` | Riwayat aktivitas berdasarkan sesi dan halaman |
| `akun_admin_olshop` | Akun dan autentikasi admin |
| `akun_pelanggan` | Akun pelanggan dan keterkaitan dengan pengguna |
| `foto_produk` | Foto asli produk |
| `arsip_produk` | Penanda produk yang diarsipkan |

Relasi utama menghubungkan kategori dengan produk, pengguna dengan pesanan, serta produk dengan pesanan, foto, dan arsip produk.

## Instalasi dan Cara Menjalankan

### 1. Siapkan server lokal

Pasang XAMPP dengan PHP 8.x serta pastikan ekstensi MySQLi tersedia. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.

### 2. Salin proyek

Unduh atau clone repository ini, lalu tempatkan folder proyek dengan nama `admin-olshop` di:

```text
C:\xampp\htdocs\admin-olshop
```

Pastikan `index.php` dan `koneksi.php` berada langsung di dalam folder tersebut, bukan di subfolder tambahan.

### 3. Impor database

1. Buka [phpMyAdmin](http://localhost/phpmyadmin/).
2. Buat database bernama `db_adminlte2`.
3. Pilih database tersebut, lalu buka menu **Import**.
4. Impor ekspor SQL proyek yang telah disertakan atau diserahkan bersama kode aplikasi. Ekspor harus berisi struktur versi akhir, termasuk tabel akun admin, akun pelanggan, foto, arsip, serta kolom `pesanan.status_pesanan`.
5. Pastikan pengaturan host, username, password, dan nama database pada `koneksi.php` sesuai dengan konfigurasi MySQL lokal.

> Jika ekspor berasal dari database versi akhir, tidak perlu menjalankan ulang SQL migrasi atau installer fitur lama.

### 4. Buat akun admin lokal

Jika belum ada akun admin, buka folder proyek melalui VS Code, lalu pilih **Terminal → New Terminal** dan jalankan perintah PowerShell berikut:

```powershell
& "C:\xampp\php\php.exe" buat-admin.php
```

Masukkan username admin baru (3–50 karakter) dan password minimal 12 karakter, lalu konfirmasi password. Buat akun khusus untuk pengujian; password tidak perlu ditulis di README atau dikirim ke GitHub.

### 5. Buka aplikasi

| Halaman | Alamat lokal |
| --- | --- |
| Login bersama | [pelanggan/masuk.php](http://localhost/admin-olshop/pelanggan/masuk.php) |
| Dashboard admin | [index.php](http://localhost/admin-olshop/index.php) |
| Kelola toko | [kelola-toko.php](http://localhost/admin-olshop/kelola-toko.php) |
| Katalog pelanggan | [pelanggan/](http://localhost/admin-olshop/pelanggan/) |
| Daftar akun pelanggan | [pelanggan/index.php?halaman=daftar](http://localhost/admin-olshop/pelanggan/index.php?halaman=daftar) |
| Laporan penjualan | [toko-laporan.php](http://localhost/admin-olshop/toko-laporan.php) |
| Cetak laporan | [toko-laporan-cetak.php](http://localhost/admin-olshop/toko-laporan-cetak.php) |

Jika database berisi struktur saja, tambahkan kategori dan produk melalui akun admin sebelum mencoba pemesanan pelanggan.

## Alur Penggunaan

1. **Admin** masuk, menambahkan kategori dan produk, mengatur stok, serta mengunggah foto.
2. **Pelanggan** membuka katalog, mendaftar atau login, memilih produk dan jumlah, lalu membuat pesanan.
3. Sistem mencatat transaksi ke database dan mengurangi stok sesuai jumlah barang yang dipesan.
4. **Admin** memproses pesanan dan memperbarui statusnya.
5. **Pelanggan** dapat melihat status terbaru melalui menu **Pesanan Saya**.
6. **Admin** dapat melihat laporan penjualan pada periode 7 atau 30 hari dan mencetaknya.

Alur status pesanan:

```text
Menunggu diproses → Diproses → Dikirim → Selesai
                         │
                         └── Dibatalkan (sebelum dikirim)
```

Pesanan yang masih menunggu juga dapat dibatalkan oleh admin. Pesanan lama yang belum memiliki status ditandai sebagai **Belum dicatat**.

## Laporan Penjualan dan Pencetakan

1. Login sebagai admin.
2. Buka menu **Laporan Penjualan** dan pilih periode **7 hari** atau **30 hari**.
3. Pilih **Cetak Laporan**.
4. Klik **Cetak / Simpan PDF** untuk membuka pratinjau cetak browser.
5. Pilih kertas A4 dengan orientasi lanskap, lalu pilih printer atau **Save as PDF**.

Laporan cetak mencakup seluruh pesanan pada periode terpilih, tanggal transaksi, pelanggan, produk, jumlah, harga total, dan status. Ringkasan dihitung berdasarkan tanggal pemesanan, bukan tanggal perubahan status.

## Pengujian Fungsional

Gunakan data dan akun demonstrasi untuk menguji alur berikut.

| Skenario | Hasil yang diharapkan |
| --- | --- |
| Login sebagai admin | Dashboard dapat diakses |
| Pelanggan membuka URL dashboard | Akses ditolak atau diarahkan ke login admin |
| Tambah atau edit produk | Perubahan tercatat di database |
| Unggah foto | Foto yang sesuai tampil di katalog pelanggan |
| Buat pesanan dengan stok mencukupi | Pesanan tersimpan dan stok berkurang |
| Pesan melebihi stok | Pemesanan ditolak |
| Ubah status pesanan | Status diperbarui di riwayat pelanggan |
| Pilih periode laporan | Nilai dan jumlah pesanan mengikuti rentang tanggal |
| Cetak / simpan PDF | Pratinjau laporan dapat dibuka |

## Batasan Aplikasi

- Aplikasi dikembangkan untuk penggunaan lokal dan demonstrasi akademik, bukan layanan e-commerce produksi yang siap dipublikasikan.
- Pembayaran online dan integrasi jasa pengiriman belum tersedia.
- Pembatalan hanya mengubah status pesanan; pengembalian stok dilakukan secara manual.
- Nilai laporan mencerminkan harga seluruh pesanan yang tercatat, termasuk pesanan dibatalkan. Nilai tersebut bukan bukti pembayaran atau pendapatan bersih.

## Keamanan dan Pengumpulan Repository

Untuk GitHub, gunakan database ekspor yang telah dibersihkan: sertakan struktur tabel dan, jika dibutuhkan, data contoh fiktif. Jangan mengunggah password, hash password akun sebenarnya, email atau data pelanggan asli, ID sesi, atau cadangan database pribadi. Pastikan `koneksi.php` tidak menyimpan kredensial rahasia; gunakan konfigurasi lokal atau contoh konfigurasi jika diperlukan.

---

© 2026 Narendra Ilham Akbar — Proyek akademik Teknik Informatika.
