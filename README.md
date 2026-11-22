# Reservasi Meja Perpustakaan Kota Bogor

Aplikasi web untuk mengelola reservasi meja pengunjung Perpustakaan Kota Bogor. Sistem menyediakan akun anggota dan administrator, denah serta pemilihan meja, reservasi, check-in QR, pemantauan penggunaan meja, dan laporan.

## Teknologi

- PHP 8.2 atau lebih baru
- Laravel 12
- MySQL / MariaDB
- Composer
- Node.js dan npm
- Vite untuk membangun aset CSS dan JavaScript

## Persyaratan

Pastikan perangkat sudah memiliki:

- XAMPP dengan Apache, MySQL, dan ekstensi PHP yang dibutuhkan Laravel (termasuk `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, dan `gd`).
- Composer.
- Node.js dan npm.

Untuk pengembangan lokal di Windows, contoh perintah npm menggunakan `npm.cmd`. Ini dapat digunakan jika PowerShell memblokir skrip `npm.ps1`.

## Instalasi lokal (XAMPP)

1. **Jalankan MySQL** dari XAMPP Control Panel. Apache diperlukan jika aplikasi akan diakses melalui konfigurasi virtual host; untuk langkah pengembangan di bawah, server Laravel akan dijalankan dengan Artisan.
2. **Buat database kosong** bernama `reservasi_meja_perpus` melalui phpMyAdmin atau MySQL. Gunakan collation `utf8mb4_unicode_ci` jika diminta.
3. **Clone repository** dan masuk ke folder project:

   ```bash
   git clone https://github.com/L1ppyy/Reservasi-Meja-Perpus.git
   cd Reservasi-Meja-Perpus
   ```

   Jika repository bersifat privat, pastikan akun GitHub memiliki akses.
4. **Pasang dependency PHP**:

   ```bash
   composer install
   ```

5. **Buat file konfigurasi lokal**:

   Windows PowerShell:
   ```powershell
   Copy-Item .env.example .env
   ```

   macOS / Linux:
   ```bash
   cp .env.example .env
   ```

6. **Sesuaikan konfigurasi database** di `.env`. Untuk instalasi XAMPP standar, nilai awal biasanya:
   - `DB_CONNECTION=mysql`
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_DATABASE=reservasi_meja_perpus`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=` (kosong, kecuali MySQL lokal memakai password)

7. **Buat application key dan jalankan migrasi + seeder**:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```

   Seeder menambahkan data meja awal untuk ruang baca. Seeder tidak membuat akun administrator bawaan.

8. **Buat akun administrator** secara interaktif:

   ```bash
   php artisan app:create-admin
   ```

   Ikuti prompt untuk memasukkan nama, email, dan password administrator. Gunakan password kuat minimal 12 karakter. Jangan membagikan kredensial administrator.

9. **Pasang dependency frontend dan build aset**:

   Windows PowerShell:
   ```powershell
   npm.cmd install
   npm.cmd run build
   ```

   Terminal lain:
   ```bash
   npm install
   npm run build
   ```

10. **Jalankan aplikasi untuk pengembangan lokal**:

    ```bash
    php artisan serve
    ```

    Buka alamat yang ditampilkan Artisan (umumnya http://127.0.0.1:8000).

## Mengakses dari perangkat lain di jaringan lokal

Untuk uji coba pada jaringan lokal yang sama, jalankan:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```
Jika menggunakan integrasi Google Login atau membutuhkan URL aplikasi yang konsisten, sesuaikan `APP_URL` pada `.env` dengan alamat server yang digunakan, kemudian jalankan `php artisan config:clear`.

Pastikan URL callback Google OAuth dan domain reCAPTCHA juga sesuai dengan alamat yang digunakan.

Buka `http://ALAMAT-IP-KOMPUTER-SERVER:8000` dari perangkat lain. Pastikan firewall mengizinkan koneksi pada port tersebut dan kedua perangkat berada pada jaringan yang sama.

Penggunaan HTTP pada jaringan lokal memiliki keterbatasan keamanan dan fitur browser, termasuk akses kamera/QR pada beberapa perangkat. Untuk penggunaan publik/produksi, gunakan HTTPS dan konfigurasi web server yang benar. Jangan mengekspos server development Artisan langsung ke internet.

## Integrasi Google Login dan reCAPTCHA

reCAPTCHA digunakan pada proses autentikasi yang mewajibkan validasi CAPTCHA. Isi `NOCAPTCHA_SITEKEY` dan `NOCAPTCHA_SECRET` dengan pasangan key yang sesuai untuk domain yang digunakan.

Untuk pengembangan lokal, daftarkan domain yang digunakan, misalnya `localhost` atau `127.0.0.1`. Jika aplikasi diakses melalui jaringan LAN, daftarkan juga domain atau alamat IP yang digunakan sesuai dukungan konfigurasi Google reCAPTCHA.

Jangan menggunakan secret key pada kode frontend atau membagikannya.

Jika fitur Google Login digunakan, isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan bila diperlukan `GOOGLE_REDIRECT_URI` di `.env`. Pastikan Authorized redirect URI pada Google Cloud Console sama persis dengan URL callback aplikasi yang digunakan.

Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
```

## Menjalankan pengujian

Pengujian menggunakan database MySQL khusus bernama `reservasi_meja_test`, bukan database aplikasi. Buat database kosong tersebut terlebih dahulu di MySQL lokal, lalu jalankan:

```bash
php artisan test
```

Konfigurasi test dipaksa melalui `phpunit.xml` dan dilindungi oleh pemeriksaan di `tests/TestCase.php`. Jangan mengganti database pengujian menjadi database aplikasi atau database yang berisi data penting. Pengujian dapat menghapus dan membuat ulang tabel pada database khusus test.

Panduan tambahan tersedia di [docs/testing-database.md](docs/testing-database.md).

## Perintah yang sering digunakan

| Perintah | Kegunaan |
| --- | --- |
| `php artisan migrate --seed` | Menjalankan migrasi dan mengisi data meja awal |
| `php artisan app:create-admin` | Membuat akun administrator |
| `php artisan test` | Menjalankan seluruh pengujian |
| `npm.cmd run build` | Build aset frontend di Windows PowerShell |
| `php artisan config:clear` | Menghapus cache konfigurasi |

## Keamanan dan konfigurasi

- Jangan commit file `.env`, application key, password, OAuth secret, atau reCAPTCHA secret.
- Gunakan `APP_DEBUG=false` pada lingkungan produksi.
- Gunakan HTTPS untuk deployment produksi.
- Buat backup database secara berkala.
- Jangan menjalankan pengujian pada database aplikasi atau database produksi.

## Lisensi

Hak penggunaan dan distribusi project mengikuti ketentuan yang ditetapkan pemilik repository.
