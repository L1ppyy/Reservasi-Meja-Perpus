<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Booking diblokir sampai waktu ini (null = tidak diblokir). Kolom ini yang dicek saat booking baru dibuat.
            $table->dateTime('booking_blocked_until')->nullable()->after('is_active');
            // Hitungan "tidak hadir" dimulai dari titik ini: diisi saat blokir diberlakukan atau admin mereset,
            // supaya kesalahan lama tidak dihukum dua kali.
            $table->dateTime('no_show_reset_at')->nullable()->after('booking_blocked_until');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['booking_blocked_until', 'no_show_reset_at']);
        });
    }
};
