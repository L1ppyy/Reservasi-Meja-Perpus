<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membersihkan sisa fitur denah interaktif yang dilepas: tabel map_items dan kolom posisi
     * di desks. Aman dijalankan walau migrasi lama (add_floor_map) tidak pernah dijalankan:
     * semuanya dicek dulu sebelum dihapus.
     */
    public function up(): void
    {
        Schema::dropIfExists('map_items');

        $cols = array_values(array_filter(
            ['pos_x', 'pos_y', 'width', 'height'],
            fn ($c) => Schema::hasColumn('desks', $c)
        ));

        if ($cols) {
            Schema::table('desks', fn (Blueprint $table) => $table->dropColumn($cols));
        }
    }

    public function down(): void
    {
        // Fitur denah dilepas; tidak ada yang perlu dikembalikan.
    }
};
