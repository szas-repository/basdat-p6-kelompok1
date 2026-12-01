# Sistem Informasi Distribusi Air Minum Rizvia

Proyek Mata Kuliah Basis Data (KOM120F)  
Kelompok 1 – Paralel 6 Program Studi Statistika dan Sains Data IPB University – 2026

## Deskripsi Proyek
Sistem Informasi Distribusi Air Minum Rizvia merupakan aplikasi berbasis web yang dirancang untuk mendukung pengelolaan operasional distribusi air minum secara terintegrasi menggunakan PHP dan PostgreSQL. Aplikasi ini menghubungkan transaksi pelanggan, pesanan, pembayaran, pengiriman, pengendalian stok gudang, sirkulasi pinjaman galon, hingga alokasi gift program pelanggan.

## Proses Bisnis Utama
Pengelolaan operasional distribusi air minum secara menyeluruh, mulai dari pencatatan data master pelanggan (Umum dan Langganan), pencatatan transaksi pesanan dan rincian produk, pemantauan pembayaran cicilan maupun pelunasan, penugasan kurir pengiriman, pengendalian stok minimum antar-gudang, sirkulasi peminjaman dan pengembalian galon beserta deposit, hingga pemberian gift pada event tertentu.

## Fitur Utama
- Dashboard ringkasan operasional dan 4 visualisasi grafik interaktif (Status Pembayaran, Metode Pembayaran, Galon Beredar, serta Stok & Kekurangan Gudang)
- Pencarian instan nama pelanggan serta filter status pembayaran dan status pengiriman tanpa reload halaman
- CRUD data pelanggan (Umum dan Langganan) dengan deteksi kolom otomatis
- CRUD data pesanan dan tampilan rincian item per pesanan
- Pencatatan pembayaran (Tunai, Transfer, QRIS) dengan validasi otomatis terhadap total tagihan dan status pelunasan melalui trigger PostgreSQL
- Pemantauan pengiriman dan penugasan kurir terintegrasi dengan status pesanan
- Pengendalian stok gudang otomatis (pengurangan dan pengembalian stok berbasis trigger) beserta peringatan stok di bawah batas minimum (`v_stok_alert`)
- Pemantauan sirkulasi galon beredar, deposit ditahan (`v_galon_beredar`), dan rekap kondisi pengembalian galon
- Manajemen event dan pencatatan pemberian gift khusus pelanggan Langganan dengan validasi kuota dan stok gift otomatis

## Teknologi
- PHP Native (ekstensi `pgsql`)
- HTML5, CSS3, JavaScript (Chart.js)
- PostgreSQL (14 Tabel Relasional, Index, Trigger PL/pgSQL, dan View)
- XAMPP (Apache Web Server)
- DBeaver & Visual Studio Code

## Isi Repository
- `DistribusiAirMinum.sql` — Skrip pembuatan 14 tabel, index, data awal, fungsi & trigger PL/pgSQL, serta view PostgreSQL.
- `db.php` — Konfigurasi koneksi PHP ke database PostgreSQL.
- `index.php` — Antarmuka web, dashboard grafik, filter data, dan fitur CRUD operasional.
- `README.md` — Panduan instalasi dan menjalankan aplikasi.

## Cara Menjalankan Aplikasi

### 1. Siapkan Folder Proyek di XAMPP
1. Download atau *clone* repository ini ke komputer Anda.
2. Buat folder baru bernama `distribusi-air-minum` di dalam direktori `htdocs` XAMPP (umumnya di `C:\xampp\htdocs\distribusi-air-minum\`).
3. Pindahkan file `DistribusiAirMinum.sql`, `db.php`, `index.php`, dan `README.md` ke dalam folder `distribusi-air-minum` tersebut.

### 2. Buat Database & Jalankan Skrip SQL di PostgreSQL
1. Pastikan layanan PostgreSQL sudah berjalan.
2. Buka **DBeaver** (atau terminal `psql`), lalu buat database baru bernama `distribusiairminum`.
3. Buka file `DistribusiAirMinum.sql` di DBeaver SQL Editor, pilih database `distribusiairminum` sebagai target koneksi aktif, lalu jalankan seluruh skrip (`Alt + X` atau *Execute SQL Script*) agar tabel, data awal, trigger, dan view terbentuk.

### 3. Sesuaikan Koneksi Database di `db.php`
1. Buka file `db.php` menggunakan VS Code atau editor teks.
2. Sesuaikan konfigurasi berikut dengan pengaturan PostgreSQL lokal Anda:
   - `$host` (umumnya `localhost`)
   - `$port` (umumnya `5432`)
   - `$dbname` (`distribusiairminum`)
   - `$user` (umumnya `postgres`)
   - `$password` (isi dengan password PostgreSQL lokal Anda)
3. Simpan perubahan pada `db.php`.

### 4. Aktifkan Ekstensi PostgreSQL di XAMPP & Jalankan Apache
1. Pastikan ekstensi `pgsql` aktif pada konfigurasi `php.ini` di XAMPP (hapus tanda `;` di depan `;extension=pgsql` jika masih ada, lalu simpan).
2. Buka **XAMPP Control Panel** dan klik **Start** pada modul **Apache**.

### 5. Buka Aplikasi di Browser
1. Buka browser dan akses alamat:
   `http://localhost/distribusi-air-minum/`
2. Aplikasi siap digunakan untuk memantau dashboard serta mengelola data pelanggan, pesanan, pembayaran, pengiriman, stok, galon, dan gift.

## Catatan
- Repository ini digunakan untuk keperluan dokumentasi dan penilaian tugas proyek Basis Data.
- Demi keamanan, gunakan kredensial database lokal masing-masing saat menjalankan di komputer sendiri.

## Struktur Folder
```text
distribusi-air-minum/
├── DistribusiAirMinum.sql
├── db.php
├── index.php
└── README.md
