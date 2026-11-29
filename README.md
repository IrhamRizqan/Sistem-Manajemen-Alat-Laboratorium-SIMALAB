# SIMALAB - Sistem Manajemen Alat Laboratorium

Aplikasi web berbasis Laravel untuk mengelola data inventaris alat laboratorium, kategori barang, data peminjam, serta transaksi peminjaman dan pengembalian

## Anggota Kelompok (IF-2)
- Irham Rizqan Zakiy - 10124055
- Rashad Shaquille Taofik - 10124050

## Teknologi Yang Digunakan
- PHP 8.3 & Laravel 13
- MySQL
- Bootstrap 5
- Blade Template Engine

## Fitur Utama
- Autentikasi petugas (Login, Register, Logout)
- Dashboard ringkasan inventaris dan barang yang perlu perhatian
- CRUD Kategori barang dengan pencarian dan proteksi hapus
- CRUD Barang laboratorium dengan filter kategori, pencarian, dan status stok
- CRUD Data Peminjam (Mahasiswa, Dosen, Staf)
- Transaksi Peminjaman dan Pengembalian dengan pembaruan stok otomatis

## Cara Menjalankan Project
1. Clone repository ini lalu masuk ke folder project
2. Install dependency PHP:
   ```bash
   composer install
   ```
3. Salin file `.env.example` menjadi `.env`, lalu sesuaikan konfigurasi database MySQL (`DB_DATABASE=simalab`)
4. Generate application key:
   ```bash
   php artisan key:generate
   ```
5. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   ```
6. Jalankan server lokal:
   ```bash
   php artisan serve
   ```

## Akun Petugas Default (Seeder)
- Email: `irham@simalab.test` / Password: `password123`
- Email: `rashad@simalab.test` / Password: `password123`