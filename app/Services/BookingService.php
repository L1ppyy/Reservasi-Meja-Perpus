<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    /* ------------------------------------------------------------------
     |  Sinkronisasi status (dipanggil scheduler & setiap request penting)
     | ------------------------------------------------------------------ */
    public function sync(): void
    {
        $now = now();
        $noShowBefore = $now->copy()->subMinutes((int) config('library.checkin_grace'));

        // Ambil ID kandidat terlebih dahulu. Setiap transisi kemudian mengunci user
        // dan booking, sehingga sinkronisasi tidak menimpa check-in/check-out bersamaan.
        $noShowIds = Booking::query()
            ->where('status', Booking::BOOKED)
            ->where('start_at', '<', $noShowBefore)
            ->orderBy('id')
            ->pluck('id');

        foreach ($noShowIds as $bookingId) {
            DB::transaction(function () use ($bookingId, $noShowBefore) {
                $candidate = Booking::find($bookingId);
                if (!$candidate) {
                    return;
                }

                $user = User::whereKey($candidate->user_id)->lockForUpdate()->first();
                if (!$user) {
                    return;
                }

                $booking = Booking::whereKey($bookingId)->lockForUpdate()->first();
                if ($booking && $booking->status === Booking::BOOKED && $booking->start_at->lt($noShowBefore)) {
                    $booking->update(['status' => Booking::NO_SHOW]);
                }
            }, 3);
        }

        $completedIds = Booking::query()
            ->where('status', Booking::ACTIVE)
            ->where('end_at', '<=', $now)
            ->orderBy('id')
            ->pluck('id');

        foreach ($completedIds as $bookingId) {
            DB::transaction(function () use ($bookingId, $now) {
                $candidate = Booking::find($bookingId);
                if (!$candidate) {
                    return;
                }

                $user = User::whereKey($candidate->user_id)->lockForUpdate()->first();
                if (!$user) {
                    return;
                }

                $booking = Booking::whereKey($bookingId)->lockForUpdate()->first();
                if ($booking && $booking->status === Booking::ACTIVE && $booking->end_at->lte($now)) {
                    $booking->update([
                        'status' => Booking::COMPLETED,
                        'checked_out_at' => $booking->end_at,
                    ]);
                }
            }, 3);
        }
    }



    /* ------------------------------------------------------------------
     |  Deteksi jadwal bentrok
     | ------------------------------------------------------------------ */
    public function hasConflict(int $deskId, Carbon $start, Carbon $end, ?int $ignoreId = null): bool
    {
        return Booking::holding()
            ->where('desk_id', $deskId)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function userHasConflict(int $userId, Carbon $start, Carbon $end, ?int $ignoreId = null): bool
    {
        return Booking::holding()
            ->where('user_id', $userId)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    /* ------------------------------------------------------------------
     |  Membuat booking
     | ------------------------------------------------------------------ */
    public function create(
        User $user,
        Desk $desk,
        Carbon $start,
        int $duration,
        string $purpose,
        ?string $purposeDetail = null,
    ): Booking
    {
        $this->sync();
        $end = $start->copy()->addMinutes($duration);
        $this->validateWindow($start, $end, $duration);

        return DB::transaction(function () use ($user, $desk, $start, $end, $purpose, $purposeDetail) {
            // Kunci pengguna terlebih dahulu agar dua request dari pengguna yang sama
            // (meskipun memilih meja berbeda) tidak melewati batas booking secara bersamaan.
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            // Semua alur pembuatan/check-in menggunakan urutan lock: user lalu desk.
            $locked = Desk::whereKey($desk->id)->lockForUpdate()->first();

            if (!$locked || !$locked->is_active) {
                throw new BookingException('Meja ini sedang dinonaktifkan.');
            }
            if ($this->hasConflict($locked->id, $start, $end)) {
                throw new BookingException('Jadwal bentrok: meja sudah dibooking pada jam tersebut. Pilih jam atau meja lain.');
            }
            if ($this->userHasConflict($user->id, $start, $end)) {
                throw new BookingException('Anda sudah punya booking lain yang bertabrakan dengan jam ini.');
            }

            $count = Booking::holding()->where('user_id', $user->id)->where('end_at', '>', now())->count();
            if ($count >= (int) config('library.max_active_bookings')) {
                throw new BookingException('Batas booking aktif tercapai (maksimal ' . config('library.max_active_bookings') . ' booking sekaligus).');
            }

            return Booking::create([
                'user_id'  => $user->id,
                'desk_id'  => $locked->id,
                'start_at' => $start,
                'end_at'        => $end,
                'purpose'       => $purpose,
                'purpose_detail'=> $purpose === 'lainnya' ? $purposeDetail : null,
                'status'        => Booking::BOOKED,
            ]);
        }, 3);
    }

   private function validateWindow(Carbon $start, Carbon $end, int $duration): void
    {
        if (!in_array($duration, config('library.durations'), true)) {
            throw new BookingException('Durasi tidak valid.');
        }
        if ($start->copy()->addMinutes((int) config('library.checkin_grace'))->lte(now())) {
            throw new BookingException('Jam mulai sudah lewat. Pilih jam yang lebih akhir.');
        }
        if ($start->gt(now()->addDays((int) config('library.max_advance_days'))->endOfDay())) {
            throw new BookingException('Booking hanya bisa dibuat maksimal ' . config('library.max_advance_days') . ' hari ke depan.');
        }
        
        // Ambil jam operasional dinamis berdasarkan tanggal mulai
        $hours = $this->getOperatingHours($start);
        if (!$hours) {
            throw new BookingException('Perpustakaan tutup pada hari tersebut.');
        }

        if ($start->minute % (int) config('library.slot_minutes') !== 0) {
            throw new BookingException('Jam mulai harus kelipatan ' . config('library.slot_minutes') . ' menit.');
        }

        $open  = $start->copy()->setTimeFromTimeString($hours['open']);
        $close = $start->copy()->setTimeFromTimeString($hours['close']);
        
        if ($start->lt($open) || $end->gt($close)) {
            throw new BookingException('Jam operasional ' . $hours['open'] . '–' . $hours['close'] . '. Booking harus selesai sebelum perpustakaan tutup.');
        }
    }

    /** Daftar jam mulai + ketersediaannya untuk satu meja pada satu tanggal. */
    public function slots(Desk $desk, Carbon $date, int $duration, ?User $user = null): array
    {
        $this->sync();

        // Ambil jam operasional dinamis
        $hours = $this->getOperatingHours($date);
        if (!$hours) {
            return [];
        }

        $open  = $date->copy()->setTimeFromTimeString($hours['open']);
        $close = $date->copy()->setTimeFromTimeString($hours['close']);
        $step  = (int) config('library.slot_minutes');
        $grace = (int) config('library.checkin_grace');

        $deskBookings = Booking::holding()->where('desk_id', $desk->id)
            ->where('start_at', '<', $close)->where('end_at', '>', $open)->get(['start_at', 'end_at']);
        $userBookings = $user
            ? Booking::holding()->where('user_id', $user->id)
                ->where('start_at', '<', $close)->where('end_at', '>', $open)->get(['start_at', 'end_at'])
            : collect();

        $overlaps = fn ($list, $s, $e) => $list->contains(fn ($b) => $b->start_at->lt($e) && $b->end_at->gt($s));

        $out = [];
        for ($t = $open->copy(); $t->copy()->addMinutes($duration)->lte($close); $t->addMinutes($step)) {
            $s  = $t->copy();
            $e  = $s->copy()->addMinutes($duration);
            $ok = $s->copy()->addMinutes($grace)->gt(now())
                && !$overlaps($deskBookings, $s, $e)
                && !$overlaps($userBookings, $s, $e);
            $out[] = ['time' => $s->format('H:i'), 'available' => $ok];
        }

        return $out;
    }

    /* ------------------------------------------------------------------
     |  Check-in via QR
     | ------------------------------------------------------------------ */

    /** Cari booking yang berhak check-in di meja ini sekarang (tanpa mengubah data). */
    public function findCheckinBooking(User $user, Desk $desk, bool $syncFirst = true): Booking
    {
        if ($syncFirst) {
            $this->sync();
        }
        $now = now();

        if (!$desk->is_active) {
            throw new BookingException('Meja ini sedang dinonaktifkan.');
        }

        $mineHere = Booking::where('user_id', $user->id)->where('desk_id', $desk->id)
            ->where('status', Booking::ACTIVE)->first();
        if ($mineHere) {
            throw new BookingException('Anda sudah check-in di meja ini. Sesi berakhir pukul ' . $mineHere->end_at->format('H:i') . '.');
        }

        if (Booking::where('user_id', $user->id)->where('status', Booking::ACTIVE)->exists()) {
            throw new BookingException('Anda masih punya sesi aktif di meja lain. Check-out terlebih dahulu.');
        }

        $busy = Booking::where('desk_id', $desk->id)->where('status', Booking::ACTIVE)->first();
        if ($busy) {
            throw new BookingException('Meja ini masih digunakan pengunjung lain hingga pukul ' . $busy->end_at->format('H:i') . '.');
        }

        $booking = Booking::where('user_id', $user->id)->where('desk_id', $desk->id)
            ->where('status', Booking::BOOKED)
            ->where('start_at', '<=', $now->copy()->addMinutes((int) config('library.checkin_early')))
            ->where('end_at', '>', $now)
            ->orderBy('start_at')->first();

        if (!$booking) {
            $next = Booking::where('user_id', $user->id)->where('desk_id', $desk->id)
                ->where('status', Booking::BOOKED)->where('start_at', '>', $now)
                ->orderBy('start_at')->first();

            if ($next) {
                throw new BookingException('Booking Anda di meja ini dimulai ' . $next->start_at->format('d/m/Y H:i')
                    . '. Check-in dibuka ' . config('library.checkin_early') . ' menit sebelum jam mulai.');
            }
            throw new BookingException('Anda tidak memiliki booking untuk meja ini saat ini. Meja mungkin dibooking pengunjung lain.');
        }

        return $booking;
    }

    public function checkIn(User $user, Desk $desk): Booking
    {
        // Sinkronisasi dilakukan sebelum transaksi untuk menghindari update massal status
        // di tengah transaksi yang sedang memegang lock user/meja.
        $this->sync();

        return DB::transaction(function () use ($user, $desk) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            $lockedDesk = Desk::whereKey($desk->id)->lockForUpdate()->first();
            if (!$lockedDesk) {
                throw new BookingException('Meja tidak ditemukan.');
            }

            // Pemeriksaan diulang setelah lock diperoleh agar request bersamaan tidak
            // sama-sama lolos saat memeriksa sesi aktif milik pengguna.
            $booking = $this->findCheckinBooking($lockedUser, $lockedDesk, false);
            $booking->refresh();
            if ($booking->status !== Booking::BOOKED) {
                throw new BookingException('Booking ini sudah tidak dapat di-check-in. Muat ulang halaman.');
            }

            $booking->update(['status' => Booking::ACTIVE, 'checked_in_at' => now()]);

            return $booking;
        }, 3);
    }

    /* ------------------------------------------------------------------
     |  Check-out, batal, perpanjang
     | ------------------------------------------------------------------ */
    public function checkOut(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            // Urutan lock user -> booking sama dengan check-in/cancel.
            $lockedUser = User::whereKey($booking->user_id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (!$lockedBooking || $lockedBooking->status !== Booking::ACTIVE) {
                throw new BookingException('Hanya sesi yang sedang berjalan yang bisa di-check-out.');
            }

            $lockedBooking->update([
                'status' => Booking::COMPLETED,
                'checked_out_at' => now(),
            ]);
        }, 3);
    }

    public function cancel(Booking $booking, string $by, ?string $reason = null): void
    {
        DB::transaction(function () use ($booking, $by, $reason) {
            // Kunci user untuk menyerialkan pembatalan dengan check-in pengguna tersebut.
            $lockedUser = User::whereKey($booking->user_id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (!$lockedBooking || !in_array($lockedBooking->status, [Booking::BOOKED, Booking::ACTIVE], true)) {
                throw new BookingException('Booking ini tidak dapat dibatalkan.');
            }

            $wasActive = $lockedBooking->status === Booking::ACTIVE;
            $lockedBooking->update([
                'status'         => Booking::CANCELLED,
                'cancelled_by'   => $by,
                'cancel_reason'  => $reason,
                'checked_out_at' => $wasActive ? now() : null,
            ]);
        }, 3);
    }

    /** Pesan alasan jika perpanjangan tidak mungkin; null jika boleh. */
    public function extendError(Booking $booking, int $minutes): ?string
    {
        if (!in_array($minutes, config('library.extend_options'), true)) {
            return 'Pilihan perpanjangan tidak valid.';
        }
        if ($booking->status !== Booking::ACTIVE || $booking->end_at->lte(now())) {
            return 'Perpanjangan hanya bisa untuk sesi yang sedang berjalan.';
        }

        $newEnd = $booking->end_at->copy()->addMinutes($minutes);
        $hours = $this->getOperatingHours($booking->end_at);
        if (!$hours) {
            return 'Perpustakaan tutup pada hari tersebut.';
        }

        $close = $booking->end_at->copy()->setTimeFromTimeString($hours['close']);

        if ($newEnd->gt($close)) {
            return 'Melewati jam tutup perpustakaan (' . $hours['close'] . ').';
        }
        if ($booking->duration_minutes + $minutes > (int) config('library.max_total_duration')) {
            return 'Melebihi batas total durasi per sesi.';
        }
        if ($this->hasConflict($booking->desk_id, $booking->end_at, $newEnd, $booking->id)) {
            return 'Meja sudah dibooking pengunjung lain setelah sesi Anda.';
        }

        return null;
    }

    public function extend(Booking $booking, int $minutes): Booking
    {
        return DB::transaction(function () use ($booking, $minutes) {
            Desk::whereKey($booking->desk_id)->lockForUpdate()->first();
            $booking->refresh();

            if ($error = $this->extendError($booking, $minutes)) {
                throw new BookingException($error);
            }

            $booking->update([
                'end_at'           => $booking->end_at->copy()->addMinutes($minutes),
                'extended_minutes' => $booking->extended_minutes + $minutes,
            ]);

            return $booking;
        });
    }

    /* ------------------------------------------------------------------
     |  Papan status meja (denah & monitoring)
     | ------------------------------------------------------------------ */
    public function boardPayload(bool $withUser = false): array
    {
        $this->sync();
        $now = now();

        $order = array_flip(config('library.zones'));
        $desks = Desk::where('is_active', true)->orderBy('code')->get()
            ->sortBy(fn (Desk $d) => sprintf('%03d-%s', $order[$d->zone] ?? 999, $d->code))->values();

        $bookings = Booking::with('user:id,name')->holding()
            ->where('end_at', '>', $now)
            ->where('start_at', '<', $now->copy()->endOfDay())
            ->orderBy('start_at')->get()->groupBy('desk_id');

        $almost  = (int) config('library.almost_done') * 60;
        $horizon = (int) config('library.booked_horizon');

        $items = $desks->map(function (Desk $d) use ($bookings, $now, $almost, $horizon, $withUser) {
            $list   = $bookings->get($d->id, collect());
            $active = $list->first(fn ($b) => $b->status === Booking::ACTIVE);
            $next   = $list->first(fn ($b) => $b->status === Booking::BOOKED);

            $status = 'available';
            $endsAt = $startsLabel = $nextAt = $user = null;
            $pending = false;

            if ($active) {
                $remaining = $active->end_at->getTimestamp() - $now->getTimestamp();
                $status    = $remaining <= $almost ? 'almost' : 'in_use';
                $endsAt    = $active->end_at->toIso8601String();
                $user      = $active->user?->name;
                $nextAt    = $next?->start_at->format('H:i');
            } elseif ($next) {
                $pending = $next->start_at->lte($now);
                if ($pending || $next->start_at->lte($now->copy()->addMinutes($horizon))) {
                    $status      = 'booked';
                    $startsLabel = $next->start_at->format('H:i');
                    $user        = $next->user?->name;
                } else {
                    $nextAt = $next->start_at->format('H:i');
                }
            }

            $row = [
                'id'          => $d->id,
                'code'        => $d->code,
                'name'        => $d->name,
                'zone'        => $d->zone,
                'capacity'    => $d->capacity,
                'status'      => $status,
                'ends_at'     => $endsAt,
                'starts_at'   => $startsLabel,
                'pending'     => $pending,
                'next_at'     => $nextAt,
            ];
            if ($withUser) {
                $row['user'] = $user;
            }

            return $row;
        })->values();

        return ['server_time' => $now->toIso8601String(), 'desks' => $items];
    }

    /** Jam operasional untuk tanggal tertentu; null berarti perpustakaan tutup. */
    public function getOperatingHours(Carbon $date): ?array
    {
        $dayOfWeek = $date->dayOfWeek; // 0 = Minggu, 1 = Senin, ..., 6 = Sabtu
        $openDays = array_map('intval', (array) config('library.open_days', []));

        if (!in_array($dayOfWeek, $openDays, true)) {
            return null;
        }

        // Sabtu & Minggu: 08.00–20.00.
        if (in_array($dayOfWeek, [0, 6], true)) {
            return [
                'open'  => config('library.weekend_open_time', '08:00'),
                'close' => config('library.weekend_close_time', '20:00'),
            ];
        }

        // Hari kerja yang buka: mengikuti konfigurasi umum (default Senin–Kamis 08.00–15.00).
        return [
            'open'  => config('library.open_time'),
            'close' => config('library.close_time'),
        ];
    }
}

