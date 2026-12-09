# Sistem Antrian (Laravel)

Aplikasi antrean memakai Laravel 12, Blade, dan MySQL. Fitur display, pendaftaran tiket, panel admin, riwayat panggilan, pengaturan tampilan, unggah gambar, dan pengumuman suara tetap tersedia.

## Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `fileinfo`, dan `mbstring`
- Composer 2
- MySQL

## Menjalankan secara lokal

Dari folder ini:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Edit `.env` untuk mengisi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`. Default database adalah `antrian`, dengan host `127.0.0.1`, port `3306`, dan user `root`.

Jalankan migrasi dan isi data awal:

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

Buka halaman berikut di jaringan yang dapat menjangkau komputer server:

- Display: `http://localhost:8000/`
- Pasien: `http://localhost:8000/pasien`
- Admin: `http://localhost:8000/admin`

Jika dipakai melalui LAN, ganti `localhost` dengan IP komputer server dan izinkan port 8000 pada Windows Firewall jaringan Private. Untuk produksi, arahkan document root web server ke folder `public`, bukan ke root proyek.

Password admin awal adalah `admin123`; segera ganti melalui **Pengaturan Sistem**. Password awal dapat diatur sebelum seeding melalui `ANTRIAN_ADMIN_PASSWORD` pada `.env`.

Migrasi antrean menggunakan tabel dengan skema yang sama seperti versi PHP sebelumnya dan tidak membuat ulang tabel yang sudah ada. Seeder hanya menambahkan data awal yang belum tersedia, jadi data antrean dan pengaturan yang ada tidak ditimpa. Jika mengadopsi instalasi lama, salin file unggahan lama ke `storage/app/public/uploads`, lalu jalankan `php artisan storage:link`.

Jalankan tes Laravel dengan:

```powershell
php artisan test
```
