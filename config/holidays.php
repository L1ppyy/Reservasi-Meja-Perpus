<?php

/*
 | Hari perpustakaan TUTUP selain hari Jumat: libur nasional, cuti bersama, dan tanggal merah lain.
 | Format: 'YYYY-MM-DD' => 'Keterangan'. Pada tanggal-tanggal ini SEMUA ruang tutup (termasuk Sabtu–Minggu).
 |
 | Sumber: SKB 3 Menteri (Menag, Menaker, MenPANRB)
 |   - Libur Nasional & Cuti Bersama 2026: No. 1497/2025, 2/2025, 5/2025 (ditetapkan 19 September 2025)
 |   - Libur Nasional & Cuti Bersama 2027: No. 1205/2026, 3/2026, 2/2026 (ditetapkan 15 September 2026)
 |
 | PERLU DIPERBARUI SETIAP TAHUN: tambahkan tanggal tahun berikutnya setelah SKB-nya terbit (biasanya September).
 |
 | Catatan: tanggal Idulfitri dan Iduladha 2027 ditetapkan lagi lewat Keputusan Menteri Agama (sidang isbat)
 | dan bisa bergeser. Jika berubah, sesuaikan baris bertanda [cek Menag] di bawah.
 | Tanggal merah dadakan (mis. libur pilkada/pemilu) cukup ditambahkan sebagai baris baru.
 */
return [

    /* ---------------------------- 2026 ---------------------------- */
    '2026-01-01' => 'Tahun Baru 2026 Masehi',
    '2026-01-16' => 'Isra Mikraj Nabi Muhammad saw.',
    '2026-02-16' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili',
    '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
    '2026-03-18' => 'Cuti Bersama Hari Suci Nyepi',
    '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
    '2026-03-20' => 'Cuti Bersama Idulfitri 1447 H',
    '2026-03-21' => 'Idulfitri 1447 H',
    '2026-03-22' => 'Idulfitri 1447 H',
    '2026-03-23' => 'Cuti Bersama Idulfitri 1447 H',
    '2026-03-24' => 'Cuti Bersama Idulfitri 1447 H',
    '2026-04-03' => 'Wafat Yesus Kristus',
    '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
    '2026-05-01' => 'Hari Buruh Internasional',
    '2026-05-14' => 'Kenaikan Yesus Kristus',
    '2026-05-15' => 'Cuti Bersama Kenaikan Yesus Kristus',
    '2026-05-27' => 'Iduladha 1447 H',
    '2026-05-28' => 'Cuti Bersama Iduladha 1447 H',
    '2026-05-31' => 'Hari Raya Waisak 2570 BE',
    '2026-06-01' => 'Hari Lahir Pancasila',
    '2026-06-16' => '1 Muharam Tahun Baru Islam 1448 H',
    '2026-08-17' => 'Proklamasi Kemerdekaan',
    '2026-08-25' => 'Maulid Nabi Muhammad saw.',
    '2026-12-24' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)',
    '2026-12-25' => 'Kelahiran Yesus Kristus (Natal)',

    /* ---------------------------- 2027 ---------------------------- */
    '2027-01-01' => 'Tahun Baru 2027 Masehi',
    '2027-01-05' => 'Isra Mikraj Nabi Muhammad saw.',
    '2027-02-05' => 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili',
    '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
    '2027-03-08' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
    '2027-03-09' => 'Cuti Bersama Idulfitri 1448 H',                // [cek Menag]
    '2027-03-10' => 'Idulfitri 1448 H',                             // [cek Menag]
    '2027-03-11' => 'Idulfitri 1448 H',                             // [cek Menag]
    '2027-03-12' => 'Cuti Bersama Idulfitri 1448 H',                // [cek Menag]
    '2027-03-15' => 'Cuti Bersama Idulfitri 1448 H',                // [cek Menag]
    '2027-03-25' => 'Cuti Bersama Wafat Yesus Kristus',
    '2027-03-26' => 'Wafat Yesus Kristus',
    '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
    '2027-05-01' => 'Hari Buruh Internasional',
    '2027-05-06' => 'Kenaikan Yesus Kristus',
    '2027-05-17' => 'Iduladha 1448 H',                              // [cek Menag]
    '2027-05-18' => 'Cuti Bersama Iduladha 1448 H',                 // [cek Menag]
    '2027-05-19' => 'Cuti Bersama Waisak 2571 BE',
    '2027-05-20' => 'Hari Raya Waisak 2571 BE',
    '2027-06-01' => 'Hari Lahir Pancasila',
    '2027-06-06' => '1 Muharam Tahun Baru Islam 1449 H',
    '2027-08-15' => 'Maulid Nabi Muhammad saw.',
    '2027-08-17' => 'Proklamasi Kemerdekaan',
    '2027-12-24' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)',
    '2027-12-25' => 'Kelahiran Yesus Kristus (Natal)',
    '2027-12-26' => 'Isra Mikraj Nabi Muhammad saw.',
];
