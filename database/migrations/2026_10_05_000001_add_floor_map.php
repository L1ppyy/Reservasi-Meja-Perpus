<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Posisi & ukuran meja pada denah ruangan (null = belum ditempatkan).
        Schema::table('desks', function (Blueprint $table) {
            $table->unsignedSmallInteger('pos_x')->nullable()->after('capacity');
            $table->unsignedSmallInteger('pos_y')->nullable()->after('pos_x');
            $table->unsignedSmallInteger('width')->nullable()->after('pos_y');
            $table->unsignedSmallInteger('height')->nullable()->after('width');
        });

        // Objek dekor denah: rak buku, pintu, jendela, loker, meja petugas, dll.
        Schema::create('map_items', function (Blueprint $table) {
            $table->id();
            $table->string('zone');
            $table->string('type', 20);          // rak | area | bulat | kursi | pintu | jendela
            $table->string('label', 40)->nullable();
            $table->unsignedSmallInteger('x');
            $table->unsignedSmallInteger('y');
            $table->unsignedSmallInteger('w');
            $table->unsignedSmallInteger('h');
            $table->timestamps();

            $table->index('zone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_items');
        Schema::table('desks', function (Blueprint $table) {
            $table->dropColumn(['pos_x', 'pos_y', 'width', 'height']);
        });
    }
};
