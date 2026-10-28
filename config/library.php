<?php

/*
 | Pengaturan operasional Libra Seat.
 | Semua nilai bisa diubah lewat .env atau langsung di file ini.
 */
return [
    // Daftar zona / ruang baca. Urutan di sini = urutan tampil di denah.
    'zones' => [
        'Ruang Baca R.A. Lasminingrat',
        'Ruang Baca Saleh Danasmita',
        'Ruang Referensi',
        'Ruang Multimedia',
    ],

    // Jam operasional (format 24 jam) & hari buka (0 = Minggu, 1 = Senin, ... 6 = Sabtu)
    'open_time'  => env('LIB_OPEN_TIME', '08:00'),
    'close_time' => env('LIB_CLOSE_TIME', '15:00'),
    'open_days'  => [0, 1, 2, 3, 4, 6],
    'weekend_open_time'  => env('LIB_WEEKEND_OPEN_TIME', '08:00'),
    'weekend_close_time' => env('LIB_WEEKEND_CLOSE_TIME', '20:00'),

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

    // Perpanjangan waktu
    'extend_options'      => [15, 30,],
    'max_total_duration'  => 360, // total durasi satu sesi (menit) termasuk perpanjangan
];
