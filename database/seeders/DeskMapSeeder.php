<?php

namespace Database\Seeders;

use App\Models\Desk;
use App\Models\MapItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Meja + denah keempat ruang baca, sesuai sketsa ruangan asli.
 * Koordinat dalam satuan kanvas ruangan (lihat config/library.php -> zone_canvas).
 * Aman dijalankan ulang: meja dicocokkan lewat kode (LAS-01, SAL-01, ...).
 *
 *   php artisan db:seed --class=DeskMapSeeder
 */
class DeskMapSeeder extends Seeder
{
    public function run(): void
    {
        $zones = config('library.zones');

        // Format meja : [nomor, x, y, lebar, tinggi]
        // Format objek: [jenis, label, x, y, lebar, tinggi]
        $layout = [
            'LAS' => [
                'zone' => 0, 'capacity' => 1,
                'desks' => [
                [12, 53, 18, 43, 31],
                [11, 128, 18, 43, 31],
                [10, 204, 18, 43, 31],
                [9, 279, 18, 43, 31],
                [8, 446, 18, 43, 31],
                [7, 521, 18, 43, 31],
                [6, 597, 18, 43, 31],
                [5, 672, 18, 43, 31],
                [4, 731, 64, 44, 42],
                [3, 731, 131, 44, 42],
                [2, 731, 199, 44, 42],
                [1, 731, 266, 44, 42],
                [13, 8, 81, 43, 42],
                [14, 8, 148, 43, 42],
                [15, 8, 215, 43, 42],
                [16, 8, 283, 43, 42],
                [17, 8, 366, 43, 42],
                [18, 8, 432, 43, 42],
                [19, 8, 496, 43, 42],
                [20, 118, 404, 35, 84],
                [21, 193, 404, 35, 84],
                ],
                'items' => [
                ['rak', 'RAK BUKU', 121, 124, 43, 210],
                ['rak', 'RAK BUKU', 247, 124, 43, 210],
                ['rak', 'RAK BUKU', 373, 124, 43, 210],
                ['rak', 'RAK BUKU', 499, 124, 43, 210],
                ['rak', 'RAK BUKU', 625, 124, 43, 210],
                ['rak', 'RAK BUKU', 344, 25, 82, 43],
                ['rak', 'RAK BUKU', 277, 516, 159, 54],
                ['area', 'LOKER', 622, 516, 74, 54],
                ['area', 'LOKER', 714, 516, 74, 54],
                ['area', 'PETUGAS', 818, 358, 82, 152],
                ['jendela', 'WINDOW', 8, 566, 269, 8],
                ['pintu', 'PINTU MASUK', 490, 566, 130, 8],
                ],
            ],
            'SAL' => [
                'zone' => 1, 'capacity' => 1,
                'desks' => [
                [9, 20, 145, 37, 51],
                [10, 20, 202, 37, 51],
                [11, 20, 259, 37, 51],
                [12, 20, 317, 37, 51],
                [14, 709, 159, 37, 53],
                [13, 709, 223, 37, 53],
                [8, 709, 285, 37, 53],
                [7, 709, 348, 37, 53],
                [6, 709, 410, 37, 53],
                [5, 709, 473, 37, 53],
                [1, 446, 597, 54, 29],
                [2, 507, 597, 50, 29],
                [3, 564, 597, 50, 29],
                [4, 620, 597, 50, 29],
                ],
                'items' => [
                ['rak', 'RAK BUKU', 148, 149, 39, 223],
                ['rak', 'RAK BUKU', 264, 149, 39, 223],
                ['rak', 'RAK BUKU', 380, 149, 39, 223],
                ['rak', 'RAK BUKU', 496, 149, 39, 223],
                ['rak', 'RAK BUKU', 602, 149, 39, 223],
                ['rak', 'RAK BUKU', 63, 22, 36, 95],
                ['rak', 'RAK BUKU', 690, 22, 36, 93],
                ['area', '', 99, 22, 37, 47],
                ['area', '', 654, 22, 36, 47],
                ['area', 'BANGKU KAYU PANJANG', 136, 20, 518, 24],
                ['area', 'PETUGAS', 62, 452, 46, 176],
                ['area', 'POJOK BACA', 319, 597, 88, 29],
                ['area', 'SOFA MERAH', 690, 565, 55, 61],
                ['bulat', 'TEMPAT DUDUK MELINGKAR', 501, 434, 123, 117],
                ['pintu', 'PINTU MASUK', 110, 624, 120, 8],
                ],
            ],
            'REF' => [
                'zone' => 2, 'capacity' => 6,
                'desks' => [
                [1, 120, 110, 153, 56],
                ],
                'items' => [
                ['rak', 'RAK BUKU', 5, 15, 325, 48],
                ['rak', 'RAK BUKU', 5, 63, 50, 154],
                ['rak', 'RAK BUKU', 5, 217, 313, 48],
                ['area', 'PETUGAS', 493, 15, 62, 153],
                ['pintu', 'PINTU MASUK', 365, 261, 78, 8],
                ],
            ],
            'MM' => [
                'zone' => 3, 'capacity' => 1,
                'desks' => [
                [3, 637, 182, 49, 80],
                [2, 637, 268, 49, 79],
                [1, 637, 353, 49, 79],
                [4, 694, 182, 49, 80],
                [5, 694, 268, 49, 79],
                [6, 694, 353, 49, 79],
                ],
                'items' => [
                ['rak', 'RAK BUKU', 698, 35, 208, 48],
                ['area', 'TV', 432, 172, 67, 260],
                ['kursi', '', 105, 142, 47, 47],
                ['kursi', '', 105, 213, 47, 47],
                ['kursi', '', 105, 284, 47, 47],
                ['kursi', '', 105, 355, 47, 47],
                ['kursi', '', 105, 426, 47, 47],
                ['kursi', '', 190, 142, 47, 47],
                ['kursi', '', 190, 213, 47, 47],
                ['kursi', '', 190, 284, 47, 47],
                ['kursi', '', 190, 355, 47, 47],
                ['kursi', '', 190, 426, 47, 47],
                ['kursi', '', 276, 142, 47, 47],
                ['kursi', '', 276, 213, 47, 47],
                ['kursi', '', 276, 284, 47, 47],
                ['kursi', '', 276, 355, 47, 47],
                ['kursi', '', 276, 426, 47, 47],
                ['pintu', 'PINTU MASUK', 575, 586, 70, 8],
                ],
            ],
        ];

        DB::transaction(function () use ($layout, $zones) {
            // Meja lama bernomor "MEJA 01" dst. (data contoh versi lama) dinonaktifkan,
            // riwayat booking-nya tetap tersimpan.
            Desk::where('code', 'like', 'MEJA %')->update(['is_active' => false]);

            MapItem::query()->delete();

            foreach ($layout as $prefix => $room) {
                $zone = $zones[$room['zone']];

                foreach ($room['desks'] as [$no, $x, $y, $w, $h]) {
                    $num = str_pad((string) $no, 2, '0', STR_PAD_LEFT);
                    Desk::updateOrCreate(['code' => "{$prefix}-{$num}"], [
                        'name'      => "MEJA {$num}",
                        'zone'      => $zone,
                        'capacity'  => $room['capacity'],
                        'is_active' => true,
                        'pos_x'     => $x,
                        'pos_y'     => $y,
                        'width'     => $w,
                        'height'    => $h,
                    ]);
                }

                foreach ($room['items'] as [$type, $label, $x, $y, $w, $h]) {
                    MapItem::create([
                        'zone' => $zone, 'type' => $type, 'label' => $label ?: null,
                        'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h,
                    ]);
                }
            }
        });
    }
}
