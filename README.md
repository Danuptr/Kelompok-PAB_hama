# Dapur Mba Sari — Backend API

Backend Laravel 13 + MySQL untuk aplikasi Android "Dapur Mba Sari" (UAS Pengembangan Aplikasi Bergerak, Kelompok 3).
Autentikasi memakai token Laravel Sanctum, password di-hash bcrypt.

## Menjalankan

Laravel jalan langsung di PC. Database bisa pakai Docker (opsi A) atau XAMPP (opsi B); pilih salah satu.
Butuh PHP 8.3+ (ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `zip`) dan Composer.

### Opsi A: database di Docker

```bash
docker compose up -d            # MySQL + phpMyAdmin
cp .env.example .env            # sekali saja
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve               # http://localhost:8000
```

| Layanan    | Alamat                    |
| ---------- | ------------------------- |
| API        | http://localhost:8000/api |
| phpMyAdmin | http://localhost:8080     |
| MySQL      | 127.0.0.1:3306, DB `uas-kel3`, user `root` tanpa password |

Matikan MySQL XAMPP dulu kalau masih jalan, karena port 3306 dipakai container.

### Opsi B: database di XAMPP

1. Buka XAMPP Control Panel, lalu Start **MySQL**. Jangan jalankan `docker compose up` bersamaan, karena sama-sama memakai port 3306.
2. Buat database `uas-kel3` (collation `utf8mb4_unicode_ci`). Bisa lewat http://localhost/phpmyadmin (Apache XAMPP harus Start juga), atau lewat terminal:
   ```bash
   C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE `uas-kel3` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
3. Salin env:
   ```bash
   cp .env.example .env
   ```
   Isi bawaan sudah cocok dengan XAMPP standar:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=uas-kel3
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Kalau user `root` XAMPP kamu diberi password, isi `DB_PASSWORD`. Kalau port MySQL diganti (misal 3307), ubah `DB_PORT`.
4. Jalankan:
   ```bash
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan serve
   ```

Catatan XAMPP:

- Laravel 13 butuh PHP 8.3 atau lebih baru. PHP bawaan XAMPP versi lama (8.2 ke bawah) tidak cukup. Cek dengan `php -v`. Kalau masih lama, pasang XAMPP versi baru atau PHP 8.3+ terpisah, dan pastikan `php` di PATH menunjuk ke versi itu.
- Kalau `composer install` gagal karena ekstensi, buka `php.ini` (XAMPP: `C:\xampp\php\php.ini`), lalu hapus tanda `;` di depan `extension=pdo_mysql`, `extension=fileinfo`, `extension=mbstring`, `extension=openssl`, dan `extension=zip`.
- Error `SQLSTATE[HY000] [2002]` berarti MySQL belum jalan, atau `DB_HOST`/`DB_PORT` salah. Error `Unknown database 'uas-kel3'` berarti langkah 2 belum dilakukan.

### Mengakses dari Android

Dari emulator Android, pakai `http://10.0.2.2:8000/api`.
Dari HP asli di Wi-Fi yang sama, jalankan `php artisan serve --host=0.0.0.0` lalu pakai IP PC, misal `http://192.168.1.10:8000/api`.

## Akun seeder

| Role     | Username | Password   | Status   |
| -------- | -------- | ---------- | -------- |
| Owner    | owner    | password   | aktif    |
| Karyawan | budi     | password   | aktif    |
| Karyawan | rina     | password   | menunggu |

Seeder juga membuat 2 shift (Shift 1 Rp 100.000, Shift 2 Rp 250.000) dan 5 menu contoh.

## Format respons

Semua endpoint mengembalikan:

```json
{ "success": true, "message": "Login berhasil", "data": { } }
```

Gagal validasi (422) menaruh detail di `data.errors`:

```json
{ "success": false, "message": "Nama wajib diisi.", "data": { "errors": { "name": ["Nama wajib diisi."] } } }
```

Kode status: 200/201 sukses, 401 belum login, 403 role/akun ditolak, 404 data tidak ada, 422 aturan bisnis atau validasi gagal.

- Header: `Accept: application/json` dan `Authorization: Bearer <token>` (kecuali `/register`, `/login`).
- Upload foto: `multipart/form-data`, field `foto` (gambar, maks 2 MB). Update dengan foto memakai `POST` + `_method=PUT`.
- Foto disajikan lewat `foto_url` (`/media/...`).
- Uang disimpan sebagai integer rupiah. Tanggal `YYYY-MM-DD`, jam `HH:MM`, timestamp ISO-8601 UTC.

## Endpoint (50)

Dokumentasi lengkap: koleksi Postman [`docs/DapurMbaSari.postman_collection.json`](docs/DapurMbaSari.postman_collection.json).
Jalankan request "Login owner" dan "Login karyawan" dulu; token tersimpan otomatis ke variabel koleksi.

| Grup      | Endpoint | Akses |
| --------- | -------- | ----- |
| Auth      | `POST /register`, `POST /login`, `POST /logout` | publik / semua |
| Profil    | `GET /me`, `PUT /me`, `PUT /me/password` | semua |
| User      | `GET/POST /users`, `GET/PUT /users/{id}`, `PUT /users/{id}/password`, `PATCH /users/{id}/approve`, `DELETE /users/{id}/reject`, `PATCH /users/{id}/status` | owner |
| Menu      | `GET/POST /menus`, `GET/PUT/DELETE /menus/{id}`, `PATCH /menus/{id}/stok` | owner |
| Penjualan | `GET/PUT /penjualan/hari-ini`, `POST /penjualan/hari-ini/tutup`, `GET /penjualan`, `GET /penjualan/{id}` | owner |
| Shift     | `GET /shifts` (semua), `POST /shifts`, `PUT/DELETE /shifts/{id}` | owner |
| Jadwal    | `GET/POST /jadwal`, `DELETE /jadwal/{id}` (owner), `GET /me/jadwal` (karyawan) | |
| QR/Absen  | `GET /qr`, `POST /qr/refresh` (owner), `POST /absen/checkin` (karyawan) | |
| Izin      | `POST /izin`, `GET /me/izin` (karyawan), `GET /izin`, `PATCH /izin/{id}/approve`, `PATCH /izin/{id}/reject` (owner) | |
| Gaji      | `GET /gaji`, `PATCH /gaji/{id}/bonus`, `PATCH /gaji/{id}/bayar` (owner), `GET /me/gaji` (karyawan) | |
| Keuangan  | `GET /saldo`, `GET/POST /transaksi`, `PUT/DELETE /transaksi/{id}` | owner |

## Aturan bisnis utama

- Karyawan register sendiri, status `menunggu`, baru bisa login setelah owner menyetujui. Akun `nonaktif` tidak bisa login.
- Penjualan hari ini dibuat otomatis dari stok menu. Terjual tidak boleh lebih dari dibawa. Tutup toko mengunci penjualan, mencatat pemasukan, dan mengembalikan stok semua menu ke 0.
- Menu yang pernah terjual hanya disembunyikan (soft delete).
- QR absen berisi token acak yang berlaku 12 jam; refresh membuat token lama tidak berlaku.
- Check-in dibuka 30 menit sebelum jam mulai sampai jam selesai shift, hanya jika karyawan punya jadwal. Gaji shift dicatat saat check-in.
- Jadwal yang lewat tanpa check-in dan tanpa izin/sakit otomatis jadi `alpa` (tidak digaji). Command: `php artisan jadwal:tandai-alpa` (juga dijalankan otomatis saat jadwal/gaji dibaca).
- Izin paling lambat H-1, sakit paling lambat 4 jam sebelum shift. Disetujui: shift tidak digaji.
- Gaji per karyawan per hari = jumlah gaji shift yang dihadiri + bonus. Ditandai dibayar: jadi pengeluaran, gaji terkunci.
- Saldo = total pemasukan - total pengeluaran. Transaksi otomatis (penjualan, gaji) tidak bisa diubah atau dihapus.

## Tabel

`users`, `menus`, `penjualan`, `penjualan_detail`, `shifts`, `jadwal`, `pengajuan_izin`, `qr_tokens`, `gaji`, `transaksi` (+ `personal_access_tokens` Sanctum).
