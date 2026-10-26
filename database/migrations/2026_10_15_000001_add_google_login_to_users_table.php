<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // ID akun Google (klaim "sub" dari Google), unik per pengguna.
            $table->string('google_id', 64)->nullable()->unique()->after('email');

            // false = akun dibuat lewat Google dan pengguna belum membuat password sendiri
            // (kolom password berisi teks acak yang tidak diketahui siapa pun).
            $table->boolean('has_password')->default(true)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'has_password']);
        });
    }
};
