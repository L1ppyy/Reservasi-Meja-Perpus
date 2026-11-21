# Membuat akun administrator pertama

Seeder utama tidak membuat akun admin atau akun contoh dengan password bawaan. Ini mencegah kredensial yang diketahui umum ikut dibuat saat aplikasi dipasang atau database di-seed.

Setelah migrasi database selesai, jalankan perintah berikut dari direktori project:

```bash
php artisan app:create-admin
```

Perintah akan meminta nama dan email administrator, ID anggota (opsional), serta password yang dimasukkan secara interaktif. Password harus minimal 12 karakter dan diminta dua kali untuk memastikan konfirmasi benar. Password tidak perlu ditulis ke source code atau disimpan dalam riwayat perintah terminal.

Akun dibuat sebagai administrator aktif. Login menggunakan email dan password yang baru saja ditentukan.

## Menjalankan seeder meja

Seeder utama tetap dapat dijalankan untuk membuat contoh data meja:

```bash
php artisan db:seed
```

Seeder tersebut tidak akan membuat akun pengguna.

## Catatan untuk instalasi lama

Perubahan ini tidak menghapus atau mengubah akun yang sudah ada di database. Bila instalasi sebelumnya pernah membuat akun admin dengan password bawaan, ubah password akun tersebut segera melalui mekanisme ganti password aplikasi sebelum sistem digunakan. Menghapus kredensial dari file saat ini juga tidak menghapus salinan pada riwayat commit Git; karena itu, rotasi password tetap wajib untuk akun lama yang mungkin pernah memakai kredensial tersebut.
