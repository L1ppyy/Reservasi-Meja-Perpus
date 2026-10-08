<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Objek dekor pada denah ruangan (bukan meja yang bisa dibooking). */
class MapItem extends Model
{
    public const TYPES = [
        'rak'     => 'Rak buku',
        'area'    => 'Area / perabot (kotak)',
        'bulat'   => 'Area bulat',
        'kursi'   => 'Kursi',
        'pintu'   => 'Pintu',
        'jendela' => 'Jendela',
    ];

    protected $fillable = ['zone', 'type', 'label', 'x', 'y', 'w', 'h'];

    /** Daftar ruang + ukuran kanvasnya, urut sesuai config/library.php. */
    public static function zones(): array
    {
        $canvas = config('library.zone_canvas', []);

        return collect(config('library.zones'))->map(fn ($name) => [
            'name' => $name,
            'w'    => $canvas[$name]['w'] ?? 900,
            'h'    => $canvas[$name]['h'] ?? 600,
            'poly' => $canvas[$name]['poly'] ?? null,
        ])->values()->all();
    }
}
