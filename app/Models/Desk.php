<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Desk extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'zone', 'capacity', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (Desk $desk) {
            if (!$desk->qr_token) {
                $desk->qr_token = Str::random(32);
            }
        });
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /** URL yang di-encode di QR Code meja. Pakai APP_URL agar tidak "localhost". */
    public function checkinUrl(): string
    {
        return rtrim(config('app.url'), '/') . '/checkin/' . $this->qr_token;
    }
}
