# Sistem Operasional & Distribusi Air Minum Rizvia

Repository ini berisi kode aplikasi web berbasis PHP dan PostgreSQL untuk pengelolaan operasional **Distribusi Air Minum Rizvia**, mencakup alur CRUD data, penyaringan pelanggan, peringatan stok gudang, pelacakan sirkulasi galon, serta pengelolaan hadiah loyalitas.

## Fitur Utama
- Manajemen data dan alur CRUD operasional
- Penyaringan data pelanggan
- Peringatan stok gudang (*warehouse stock alerts*)
- Pelacakan sirkulasi galon
- Pengelolaan hadiah loyalitas (*loyalty gift management*)

## Cara Menjalankan di Lokal
1. Pastikan PHP dan PostgreSQL sudah terpasang dan berjalan.
2. Buat database di PostgreSQL lalu *import* file skrip `.sql` yang tersedia di repository.
3. Sesuaikan konfigurasi koneksi database pada file `db.php` (atau file konfigurasi terkait).
4. Jalankan server lokal PHP:
   ```bash
   php -S localhost:8080
