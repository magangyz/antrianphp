# Versi PHP Sistem Antrian

Versi ini menyimpan antrean dan pengaturan di MySQL. Display otomatis mengumumkan nomor yang dipanggil dan menyembunyikan daftar saat tidak ada antrean yang menunggu. Jika browser memblokir suara otomatis, izinkan suara untuk situs tersebut. Admin memiliki riwayat panggilan terbaru dengan tombol untuk memanggil ulang nomor dari riwayat; riwayat tersebut juga dihapus saat antrean di-reset. Nama database default adalah `antrian`.

## Instalasi lokal

1. Pastikan MySQL dan PHP dengan ekstensi `pdo_mysql` aktif.
2. Dari folder repository, buka terminal dan jalankan:

   ```powershell
   php .\antrian_php\install.php
   ```

   Installer membuat database `antrian` jika belum ada dan tidak menghapus tabel atau data yang sudah ada.
3. Default koneksi adalah host `127.0.0.1`, port `3306`, user `root`, tanpa password. Jika konfigurasi MySQL berbeda, atur environment variable `ANTRIAN_DB_HOST`, `ANTRIAN_DB_PORT`, `ANTRIAN_DB_NAME`, `ANTRIAN_DB_USER`, dan `ANTRIAN_DB_PASSWORD`.
4. Jalankan server dari folder `antrian_php` agar alamat LAN memakai rute langsung:

   ```powershell
   cd C:\coba\antrian\antrian_php
   php -S 0.0.0.0:8000
   ```

5. Untuk komputer server dengan IP LAN `192.168.206.130`, buka:
   - Display: `http://192.168.206.130:8000/display.php`
   - Pasien: `http://192.168.206.130:8000/pasien.php`
   - Admin: `http://192.168.206.130:8000/admin.php`

   Ganti IP tersebut jika alamat IPv4 server berubah. Perangkat harus berada di jaringan yang dapat menjangkau server, dan Windows Firewall perlu mengizinkan PHP pada jaringan Private.

Password admin awal adalah `admin123`. Segera ganti melalui **Pengaturan Sistem**.

Folder PHP menyertakan `style.css` dan folder `assets` sendiri, jadi dapat disajikan sebagai folder mandiri di bawah document root web server.
