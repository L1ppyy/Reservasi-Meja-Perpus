<?php

/*
 | Pengaturan operasional Libra Seat.
 | Semua nilai bisa diubah lewat .env atau langsung di file ini.
 */
// Nama ruang dipakai di beberapa tempat di bawah; ditulis sekali di sini agar tidak salah ketik.
// PENTING: nama harus sama persis dengan kolom `zone` pada tabel meja.
$lasminingrat = 'Ruang Baca R.A. Lasminingrat';
$saleh        = 'Ruang Baca Saleh Danasmita';
$referensi    = 'Ruang Referensi';
$multimedia   = 'Ruang Multimedia';

// Jam buka standar (format 24 jam). Bisa diubah lewat .env.
$open      = env('LIB_OPEN_TIME', '08:00');
$close     = env('LIB_CLOSE_TIME', '15:00');
$lateClose = env('LIB_WEEKEND_CLOSE_TIME', '20:00');   // hanya untuk ruang yang buka lebih malam di akhir pekan

return [
    // Daftar zona / ruang baca. Urutan di sini = urutan tampil di denah.
    'zones' => [$lasminingrat, $saleh, $referensi, $multimedia],

    // Hari perpustakaan tutup penuh (0 = Minggu, 1 = Senin, ... 6 = Sabtu). Jumat tutup.
    // Hari libur nasional, cuti bersama, dan tanggal merah lain ada di config/holidays.php.
    'closed_weekdays' => [5],

    // Jam buka PER RUANG.
    //   'weekday' = Senin–Kamis, 'weekend' = Sabtu–Minggu. Formatnya [jam buka, jam tutup];
    //   null berarti ruang itu tutup pada jenis hari tersebut.
    // Penting: kunci array ini memakai nama ruang yang mengandung titik, jadi jangan dibaca lewat
    // config('library.zone_hours.NAMA RUANG') (titik dianggap pemisah). Pakai BookingService::getOperatingHours().
    'zone_hours' => [
        $lasminingrat => ['weekday' => [$open, $close], 'weekend' => [$open, $close]],       // Sabtu–Minggu tetap tutup 15.00
        $saleh        => ['weekday' => [$open, $close], 'weekend' => [$open, $lateClose]],   // satu-satunya yang buka sampai 20.00
        $referensi    => ['weekday' => [$open, $close], 'weekend' => null],                  // tutup Sabtu–Minggu
        $multimedia   => ['weekday' => [$open, $close], 'weekend' => null],                  // tutup Sabtu–Minggu
    ],

    // Dipakai untuk ruang yang tidak tercantum di 'zone_hours' (mis. ruang baru yang belum didaftarkan).
    'default_hours' => ['weekday' => [$open, $close], 'weekend' => null],

    // Jam mulai booking hanya boleh kelipatan menit ini
    'slot_minutes' => 30,

    // Pilihan durasi booking (menit)
    'durations' => [30, 60, 90, 120,],

    // Maksimal berapa hari ke depan booking boleh dibuat
    'max_advance_days' => 7,

    // Maksimal booking aktif/mendatang per pengunjung
    'max_active_bookings' => 2,

    // Check-in dibuka N menit sebelum jam mulai, dan ditutup N menit setelah jam mulai.
    // Lewat batas ini booking otomatis berstatus "Tidak hadir" dan meja dibebaskan.
    'checkin_early' => 10,
    'checkin_grace' => 15,

    // Meja berstatus kuning "Hampir selesai" jika sisa waktu <= N menit
    'almost_done' => 15,

    // Meja berstatus biru "Sudah dibooking" jika booking berikutnya dimulai dalam N menit
    'booked_horizon' => 60,

    // Sanksi "tidak hadir": booking yang tidak di-check-in sampai lewat batas toleransi dihitung tidak hadir.
    // Jika sudah `threshold` kali dalam `window_days` hari terakhir, pengunjung tidak bisa membuat booking
    // baru selama `block_days` hari. Setelah blokir berlaku, hitungan dimulai dari nol lagi.
    // Membatalkan booking SEBELUM jam mulainya tidak dihitung tidak hadir.
    'no_show' => [
        'enabled'     => env('LIB_NOSHOW_ENABLED', true),
        'threshold'   => (int) env('LIB_NOSHOW_THRESHOLD', 3),
        'window_days' => (int) env('LIB_NOSHOW_WINDOW_DAYS', 30),
        'block_days'  => (int) env('LIB_NOSHOW_BLOCK_DAYS', 7),
    ],

    // Perpanjangan waktu
    'extend_options'      => [15, 30,],
    'max_total_duration'  => 360, // total durasi satu sesi (menit) termasuk perpanjangan
];
