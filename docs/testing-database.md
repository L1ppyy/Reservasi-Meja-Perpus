# Menyiapkan database pengujian

Pengujian otomatis **tidak boleh menggunakan database aplikasi**. PHPUnit pada repository ini diarahkan ke database MySQL terpisah bernama `reservasi_meja_test`.

## 1. Buat database khusus test

Buka phpMyAdmin atau MySQL client, lalu jalankan:

```sql
CREATE DATABASE reservasi_meja_test
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Database ini boleh kosong. Migration akan dijalankan oleh test ketika diperlukan.

## 2. Periksa kredensial PHPUnit

Buka `phpunit.xml`. Pengaturan default repository menggunakan:

- Host: `127.0.0.1`
- Port: `3306`
- Database: `reservasi_meja_test`
- Username: `root`
- Password: kosong

Sesuaikan username dan password di `phpunit.xml` bila instalasi MySQL lokal menggunakan kredensial berbeda. Jangan mengganti `DB_DATABASE` menjadi nama database aplikasi.

Nilai koneksi pada `phpunit.xml` menggunakan `force="true"`, sehingga nilai dari file `.env` tidak mengganti konfigurasi khusus pengujian.

## 3. Jalankan pengujian

Dari direktori proyek:

```bash
php artisan test
```

Untuk menjalankan satu kelompok pengujian:

```bash
php artisan test --filter=BookingServiceTest
php artisan test --filter=BookingConcurrencyMySqlTest
```

Pengujian yang menggunakan `RefreshDatabase` atau `DatabaseMigrations` dapat menghapus dan membuat ulang tabel pada database pengujian. Itu sebabnya database tersebut harus terpisah dan tidak boleh berisi data aplikasi.

## 4. Pengaman otomatis

`tests/TestCase.php` memeriksa lingkungan dan koneksi database ketika aplikasi test dibuat, sebelum trait Laravel menjalankan migration atau refresh database.

- `APP_ENV` harus `testing`.
- Database MySQL harus berakhiran `_test` (database paralel seperti `reservasi_meja_test_1` juga diizinkan).
- SQLite hanya diizinkan dengan database sementara `:memory:`.
- Koneksi lain atau database MySQL yang tidak memenuhi aturan akan menghentikan test dengan pesan yang jelas.

Pemeriksaan ini adalah pengaman tambahan, bukan pengganti backup. Jangan pernah mengarahkan test ke database produksi atau database yang berisi data penting.
