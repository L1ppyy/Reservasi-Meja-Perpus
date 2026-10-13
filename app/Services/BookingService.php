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

        // Booking yang tidak di-check-in melewati batas toleransi -> Tidak hadir
        Booking::where('status', Booking::BOOKED)
            ->where('start_at', '<', $now->copy()->subMinutes((int) config('library.checkin_grace')))
            ->update(['status' => Booking::NO_SHOW]);

        // Sesi aktif yang waktunya habis -> Selesai otomatis, meja kembali tersedia
        Booking::where('status', Booking::ACTIVE)
            ->where('end_at', '<=', $now)
            ->update(['status' => Booking::COMPLETED, 'checked_out_at' => DB::raw('end_at')]);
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
            // Kunci baris meja agar dua request bersamaan tidak lolos bentrok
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
        });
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
    public function findCheckinBooking(User $user, Desk $desk): Booking
    {
        $this->sync();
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
        return DB::transaction(function () use ($user, $desk) {
            Desk::whereKey($desk->id)->lockForUpdate()->first();
            $booking = $this->findCheckinBooking($user, $desk);
            $booking->update(['status' => Booking::ACTIVE, 'checked_in_at' => now()]);

            return $booking;
        });
    }

    /* ------------------------------------------------------------------
     |  Check-out, batal, perpanjang
     | ------------------------------------------------------------------ */
    public function checkOut(Booking $booking): void
    {
        if ($booking->status !== Booking::ACTIVE) {
            throw new BookingException('Hanya sesi yang sedang berjalan yang bisa di-check-out.');
        }
        $booking->update(['status' => Booking::COMPLETED, 'checked_out_at' => now()]);
    }

    public function cancel(Booking $booking, string $by, ?string $reason = null): void
    {
        if (!in_array($booking->status, [Booking::BOOKED, Booking::ACTIVE], true)) {
            throw new BookingException('Booking ini tidak dapat dibatalkan.');
        }
        $wasActive = $booking->status === Booking::ACTIVE;

        $booking->update([
            'status'         => Booking::CANCELLED,
            'cancelled_by'   => $by,
            'cancel_reason'  => $reason,
            'checked_out_at' => $wasActive ? now() : null,
        ]);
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
        $close  = $booking->end_at->copy()->setTimeFromTimeString(config('library.close_time'));

        if ($newEnd->gt($close)) {
            return 'Melewati jam tutup perpustakaan (' . config('library.close_time') . ').';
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

    private function getOperatingHours(Carbon $date): ?array
    {
        $dayOfWeek = $date->dayOfWeek; // 0 = Minggu, 1 = Senin, ..., 5 = Jumat, 6 = Sabtu

        // Jumat tutup
        if ($dayOfWeek === 5) {
            return null;
        }

        // Sabtu & Minggu: Jam 08:00 sampai 20:00
        if ($dayOfWeek === 6 || $dayOfWeek === 0) {
            return [
                'open'  => '08:00',
                'close' => '20:00',
            ];
        }

        // Senin - Kamis: Mengikuti pengaturan default dari config
        return [
            'open'  => config('library.open_time'),
            'close' => config('library.close_time'),
        ];
    }
}

