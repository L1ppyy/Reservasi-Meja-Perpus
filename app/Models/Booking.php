<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    public const BOOKED    = 'booked';
    public const ACTIVE    = 'active';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';
    public const NO_SHOW   = 'no_show';

    public const PURPOSES = [
        'membaca' => '📖 Membaca',
        'mengerjakan_tugas' => '📝 Mengerjakan tugas',
        'belajar' => '💻 Belajar',
        'penelitian' => '🔎 Penelitian / mencari referensi',
        'diskusi_kelompok' => '👥 Diskusi kelompok',
        'membaca_bersama' => '📚 Membaca bersama',
        'lainnya' => '✏️ Keperluan lainnya',
    ];

    public const LABELS = [
        self::BOOKED    => 'Sudah dibooking',
        self::ACTIVE    => 'Sedang digunakan',
        self::COMPLETED => 'Selesai',
        self::CANCELLED => 'Dibatalkan',
        self::NO_SHOW   => 'Tidak hadir',
    ];

    protected $fillable = [
        'code', 'user_id', 'desk_id', 'start_at', 'end_at', 'purpose', 'purpose_detail', 'status',
        'checked_in_at', 'checked_out_at', 'extended_minutes',
        'cancel_reason', 'cancelled_by',
    ];

    protected $casts = [
        'start_at'       => 'datetime',
        'end_at'         => 'datetime',
        'checked_in_at'  => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $b) {
            do {
                $code = 'BK' . now()->format('ymd') . strtoupper(Str::random(4));
            } while (static::where('code', $code)->exists());
            $b->code = $code;
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function desk()
    {
        return $this->belongsTo(Desk::class);
    }

    /** Booking yang masih "memegang" meja (belum dibatalkan / selesai). */
    public function scopeHolding(Builder $q): Builder
    {
        return $q->whereIn('status', [self::BOOKED, self::ACTIVE]);
    }

    public function getPurposeLabelAttribute(): string
    {
        return self::PURPOSES[$this->purpose] ?? $this->purpose;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function getDurationMinutesAttribute(): int
    {
        return intdiv($this->end_at->getTimestamp() - $this->start_at->getTimestamp(), 60);
    }

    /** Lama meja benar-benar dipakai (menit), dihitung sejak check-in. */
    public function getUsedMinutesAttribute(): int
    {
        if (!$this->checked_in_at) {
            return 0;
        }
        $end = $this->checked_out_at ?? ($this->end_at->lt(now()) ? $this->end_at : now());

        return max(0, intdiv($end->getTimestamp() - $this->checked_in_at->getTimestamp(), 60));
    }
}
