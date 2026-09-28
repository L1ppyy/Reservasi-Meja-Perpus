<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('desks', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();          // contoh: MEJA 01
            $table->string('name');                    // contoh: Meja Baca Jendela
            $table->string('zone')->default('Umum');   // pengelompokan di denah
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->string('qr_token', 64)->unique();  // token rahasia di QR meja
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desks');
    }
};
