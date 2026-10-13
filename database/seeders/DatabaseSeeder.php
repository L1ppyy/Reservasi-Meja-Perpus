<?php

namespace Database\Seeders;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // GANTI password ini setelah login pertama!
        User::firstOrCreate(['email' => 'admin@perpus.test'], [
            'name' => 'Admin Perpustakaan', 'member_id' => 'ADM001',
            'password' => 'admin12345', 'role' => 'admin',
        ]);

        User::firstOrCreate(['email' => 'member@perpus.test'], [
            'name' => 'Pengunjung Contoh', 'member_id' => 'AGT0001',
            'password' => 'member12345', 'role' => 'member',
        ]);

        // Contoh meja per ruang baca: [dari nomor, sampai nomor, kapasitas].
        // Sesuaikan jumlah meja dengan kondisi asli, atau kelola dari menu Kelola Meja.
        $zones = [
            'Ruang Baca R.A. Lasminingrat'    => [1, 4, 1],
            'Ruang Baca Saleh Danasmita' => [5, 8, 1],
            'Ruang Referensi'            => [9, 10, 2],
            'Ruang Multimedia'           => [11, 12, 1],
        ];

        foreach ($zones as $zone => [$from, $to, $capacity]) {
            for ($i = $from; $i <= $to; $i++) {
                $code = 'MEJA ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                Desk::updateOrCreate(['code' => $code], [
                    'name' => $code, 'zone' => $zone, 'capacity' => $capacity,
                ]);
            }
        }
    }
}
