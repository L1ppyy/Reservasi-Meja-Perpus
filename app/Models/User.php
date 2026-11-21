<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'member_id', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
            'has_password'      => 'boolean',
            'booking_blocked_until' => 'datetime',
            'no_show_reset_at'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Password diubah lewat jalur biasa (daftar, ganti, reset lewat email, "buat password")
        // berarti pengguna kini punya password yang ia ketahui. Alur Google mengisi has_password
        // sendiri (false), jadi tidak ikut tertimpa.
        static::saving(function (self $user) {
            if ($user->isDirty('password') && !$user->isDirty('has_password')) {
                $user->has_password = true;
            }
        });
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Pakai email reset password berbahasa Indonesia, bukan bawaan Laravel. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
