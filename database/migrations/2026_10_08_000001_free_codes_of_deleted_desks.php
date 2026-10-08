<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Meja yang sudah terlanjur dihapus (soft delete) sebelum perbaikan masih "mengunci"
     * kodenya, sehingga kode itu tidak bisa dipakai meja baru. Beri akhiran seperti pada
     * proses hapus yang baru: "MEJA 01" -> "MEJA 01#hapus12".
     */
    public function up(): void
    {
        DB::table('desks')
            ->whereNotNull('deleted_at')
            ->where('code', 'not like', '%#hapus%')
            ->orderBy('id')
            ->get(['id', 'code'])
            ->each(fn ($d) => DB::table('desks')->where('id', $d->id)
                ->update(['code' => $d->code . '#hapus' . $d->id]));
    }

    public function down(): void
    {
        // Tidak ada yang perlu dikembalikan.
    }
};
