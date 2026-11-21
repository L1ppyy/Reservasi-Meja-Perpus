<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Aturan sanksi "tidak hadir" (no-show). Semua angka dibaca dari config('library.no_show').
 *
 * - Booking jadi "Tidak hadir" otomatis oleh BookingService::sync() bila tidak di-check-in sampai lewat toleransi.
 * - Begitu jumlah tidak hadir (dalam jendela waktu) mencapai batas, booking baru diblokir beberapa hari.
 * - Saat blokir berlaku, hitungan direset: pengunjung tidak dihukum dua kali untuk kesalahan yang sama.
 * - Admin bisa memulihkan (buka blokir + reset hitungan) dari halaman Kelola Pengguna.
 */
class NoShowPolicy
{
    public static function enabled(): bool
    {
        return (bool) config('library.no_show.enabled') && self::threshold() > 0;
    }

    public static function threshold(): int
    {
        return max(0, (int) config('library.no_show.threshold'));
    }

    public static function windowDays(): int
    {
        return max(1, (int) config('library.no_show.window_days'));
    }

    public static function blockDays(): int
    {
        return max(1, (int) config('library.no_show.block_days'));
    }

    /** Hitungan tidak hadir hanya melihat booking yang mulai setelah titik ini. */
    public static function countingSince(User $user): Carbon
    {
        $since = now()->subDays(self::windowDays());

        return $user->no_show_reset_at && $user->no_show_reset_at->gt($since)
            ? $user->no_show_reset_at->copy()
            : $since;
    }

    public static function count(User $user): int
    {
        return Booking::where('user_id', $user->id)
            ->where('status', Booking::NO_SHOW)
            ->where('start_at', '>=', self::countingSince($user))
            ->count();
    }

    public static function isBlocked(User $user): bool
    {
        return self::enabled()
            && $user->booking_blocked_until !== null
            && $user->booking_blocked_until->isFuture();
    }

    /**
     * Dipanggil tepat setelah sebuah booking milik $user ditandai "Tidak hadir" (di dalam transaksi,
     * user sudah dikunci). Memberlakukan blokir bila batas tercapai.
     */
    public static function evaluate(User $user): void
    {
        if (!self::enabled() || self::isBlocked($user)) {
            return;
        }

        if (self::count($user) >= self::threshold()) {
            $user->forceFill([
                'booking_blocked_until' => now()->addDays(self::blockDays()),
                'no_show_reset_at'      => now(),
            ])->save();
        }
    }

    /** Buka blokir dan mulai hitungan dari nol (aksi admin). */
    public static function lift(User $user): void
    {
        $user->forceFill([
            'booking_blocked_until' => null,
            'no_show_reset_at'      => now(),
        ])->save();
    }

    /** Ringkasan untuk ditampilkan di halaman pengunjung & admin. */
    public static function status(User $user): array
    {
        $count = self::enabled() ? self::count($user) : 0;

        return [
            'enabled'    => self::enabled(),
            'blocked'    => self::isBlocked($user),
            'until'      => $user->booking_blocked_until,
            'count'      => $count,
            'threshold'  => self::threshold(),
            'remaining'  => max(0, self::threshold() - $count),
            'window'     => self::windowDays(),
            'block_days' => self::blockDays(),
        ];
    }
}
