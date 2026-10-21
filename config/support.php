<?php

/*
 | Informasi bantuan yang ditampilkan di menu Pengaturan > Bantuan.
 | Isi lewat .env (kosongkan yang tidak dipakai; yang kosong tidak ditampilkan), misalnya:
 |   SUPPORT_PHONE="(0251) 1234567"
 |   SUPPORT_WHATSAPP="0812-3456-7890"
 |   SUPPORT_EMAIL="layanan@perpustakaan.example"
 |   SUPPORT_HOURS="Senin–Kamis 08.00–15.00"
 |   SUPPORT_ADDRESS="Jl. Contoh No. 1, Bogor"
 */
return [
    'version' => env('APP_VERSION', '1.0'),

    'contact' => [
        'phone'    => env('SUPPORT_PHONE'),
        'whatsapp' => env('SUPPORT_WHATSAPP'),
        'email'    => env('SUPPORT_EMAIL'),
        'hours'    => env('SUPPORT_HOURS'),
        'address'  => env('SUPPORT_ADDRESS'),
    ],
];
