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

                    // User sudah terkunci di transaksi ini, jadi hitungan & blokir aman dari balapan request.
                    NoShowPolicy::evaluate($user);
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
        $this->validateWindow($start, $end, $duration, (string) $desk->zone);

        return DB::transaction(function () use ($user, $desk, $start, $end, $purpose, $purposeDetail) {
            // Kunci pengguna terlebih dahulu agar dua request dari pengguna yang sama
            // (meskipun memilih meja berbeda) tidak melewati batas booking secara bersamaan.
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            if (NoShowPolicy::isBlocked($lockedUser)) {
                throw new BookingException(
                    'Booking Anda diblokir sementara sampai ' . $lockedUser->booking_blocked_until->format('d/m/Y H:i')
                    . ' karena beberapa kali tidak hadir. Silakan hubungi petugas perpustakaan jika ada kendala.'
                );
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

    private function validateWindow(Carbon $start, Carbon $end, int $duration, string $zone): void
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
        
        // Jam operasional ruang ini pada tanggal mulai (null = tutup: Jumat, tanggal merah, atau ruang tutup di akhir pekan)
        $hours = $this->getOperatingHours($start, $zone);
        if (!$hours) {
            throw new BookingException($this->closureReason($start, $zone) ?? 'Perpustakaan tutup pada hari tersebut.');
        }

        if ($start->minute % (int) config('library.slot_minutes') !== 0) {
            throw new BookingException('Jam mulai harus kelipatan ' . config('library.slot_minutes') . ' menit.');
        }

        $open  = $start->copy()->setTimeFromTimeString($hours['open']);
        $close = $start->copy()->setTimeFromTimeString($hours['close']);
        
        if ($start->lt($open) || $end->gt($close)) {
            throw new BookingException('Jam operasional ' . $zone . ' ' . $hours['open'] . '–' . $hours['close'] . '. Booking harus selesai sebelum ruangan tutup.');
        }
    }

    /** Daftar jam mulai + ketersediaannya untuk satu meja pada satu tanggal. */
    public function slots(Desk $desk, Carbon $date, int $duration, ?User $user = null): array
    {
        $this->sync();

        // Jam operasional ruang tempat meja ini berada
        $hours = $this->getOperatingHours($date, (string) $desk->zone);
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

            if (NoShowPolicy::isBlocked($lockedUser)) {
                throw new BookingException(
                    'Check-in tidak dapat dilakukan karena akun Anda diblokir sementara sampai '
                    . $lockedUser->booking_blocked_until->format('d/m/Y H:i')
                    . ' akibat beberapa kali tidak hadir. Silakan hubungi petugas perpustakaan jika ada kendala.'
                );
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

        $booking->refresh()->load(['desk', 'user']);
        if ($booking->user) {
            app(InAppNotificationService::class)->sendOnce(
                $booking->user,
                'booking_cancelled',
                'Booking dibatalkan',
                'Booking ' . $booking->code . ' di meja ' . ($booking->desk?->code ?? '-') . ' telah dibatalkan' . ($by === 'admin' ? ' oleh petugas.' : '.'),
                $booking,
            );
        }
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
        $zone  = $booking->desk?->zone;
        $hours = $this->getOperatingHours($booking->end_at, $zone !== null ? (string) $zone : null);
        if (!$hours) {
            return 'Perpustakaan tutup pada hari tersebut.';
        }

        $close = $booking->end_at->copy()->setTimeFromTimeString($hours['close']);

        if ($newEnd->gt($close)) {
            return 'Melewati jam tutup ruangan (' . $hours['close'] . ').';
        }
        if ($booking->duration_minutes + $minutes > (int) config('library.max_total_duration')) {
            return 'Melebihi batas total durasi per sesi.';
        }
        if ($this->hasConflict($booking->desk_id, $booking->end_at, $newEnd, $booking->id)) {
            return 'Meja sudah dibooking pengunjung lain setelah sesi Anda.';
        }
        if ($this->userHasConflict($booking->user_id, $booking->end_at, $newEnd, $booking->id)) {
            return 'Anda memiliki booking lain yang bertabrakan dengan waktu perpanjangan ini.';
        }

        return null;
    }

    public function extend(Booking $booking, int $minutes): Booking
    {
        return DB::transaction(function () use ($booking, $minutes) {
            // Urutan lock user -> desk -> booking menyelaraskan perpanjangan dengan
            // pembuatan booking dan check-in, sekaligus menyerialkan perubahan jadwal
            // dari pengguna yang sama pada meja yang berbeda.
            $lockedUser = User::whereKey($booking->user_id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new BookingException('Akun pengguna tidak ditemukan.');
            }

            $lockedDesk = Desk::whereKey($booking->desk_id)->lockForUpdate()->first();
            if (!$lockedDesk) {
                throw new BookingException('Meja tidak ditemukan.');
            }

            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (!$lockedBooking) {
                throw new BookingException('Booking tidak ditemukan.');
            }

            if ($error = $this->extendError($lockedBooking, $minutes)) {
                throw new BookingException($error);
            }

            $lockedBooking->update([
                'end_at'           => $lockedBooking->end_at->copy()->addMinutes($minutes),
                'extended_minutes' => $lockedBooking->extended_minutes + $minutes,
            ]);

            return $lockedBooking;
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

        // Jam buka hari ini per ruang (dihitung sekali per ruang, bukan per meja).
        $todayInfo = [];
        $infoFor = function (string $zone) use (&$todayInfo, $now) {
            if (!isset($todayInfo[$zone])) {
                $h = $this->getOperatingHours($now, $zone);
                $todayInfo[$zone] = [
                    'hours'  => $h ? str_replace(':', '.', $h['open']) . '–' . str_replace(':', '.', $h['close']) : null,
                    'closed' => $h ? null : $this->closureReason($now, $zone),
                ];
            }

            return $todayInfo[$zone];
        };

        $items = $desks->map(function (Desk $d) use ($bookings, $now, $almost, $horizon, $withUser, $infoFor) {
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
            ] + $infoFor((string) $d->zone);   // + 'hours' (jam buka hari ini) dan 'closed' (alasan tutup, jika tutup)
            if ($withUser) {
                $row['user'] = $user;
            }

            return $row;
        })->values();

        return ['server_time' => $now->toIso8601String(), 'desks' => $items];
    }

    /* ------------------------------------------------------------------
     |  Jam operasional (per ruang, hari libur, Jumat tutup)
     | ------------------------------------------------------------------ */

    /**
     * Jam operasional untuk tanggal tertentu: ['open' => '08:00', 'close' => '15:00'], atau null bila tutup.
     *
     * - Dengan $zone: jam buka ruang itu. Null bila Jumat, hari libur/cuti bersama, atau ruang tutup di jenis hari tsb.
     * - Tanpa $zone: jangkauan terluas semua ruang (buka paling awal – tutup paling akhir) pada tanggal itu.
     */
    public function getOperatingHours(Carbon $date, ?string $zone = null): ?array
    {
        if ($this->isLibraryClosed($date)) {
            return null;
        }

        $type = $this->dayType($date);

        return $zone !== null ? $this->zoneHours($zone, $type) : $this->widestHours($type);
    }

    /**
     * Kalimat alasan bila $zone (atau seluruh perpustakaan) tutup pada tanggal itu; null bila buka.
     * Dipakai untuk pesan error booking dan keterangan di halaman.
     */
    public function closureReason(Carbon $date, ?string $zone = null): ?string
    {
        if (($holiday = $this->holidayName($date)) !== null) {
            return 'Perpustakaan tutup pada hari libur: ' . $holiday . '.';
        }

        if ($this->isClosedWeekday($date)) {
            return 'Perpustakaan tutup setiap hari ' . $this->closedWeekdayNames() . '.';
        }

        $type = $this->dayType($date);

        if ($zone !== null) {
            if ($this->zoneHours($zone, $type) === null) {
                return $zone . ($type === 'weekend' ? ' tutup pada hari Sabtu dan Minggu.' : ' tutup pada hari tersebut.');
            }

            return null;
        }

        return $this->widestHours($type) === null ? 'Perpustakaan tutup pada hari tersebut.' : null;
    }

    /** Nama hari libur/cuti bersama pada tanggal itu (dari config/holidays.php), atau null. */
    public function holidayName(Carbon $date): ?string
    {
        $holidays = (array) config('holidays', []);

        return $holidays[$date->format('Y-m-d')] ?? null;
    }

    /** Jam buka paling awal (jam bulat) di semua ruang — dipakai grafik laporan. */
    public function earliestOpenHour(): int
    {
        $min = null;
        foreach ($this->allZoneHours() as $h) {
            $hour = (int) substr($h['open'], 0, 2);
            $min  = $min === null ? $hour : min($min, $hour);
        }

        return $min ?? 8;
    }

    /** Jam tutup paling akhir (dibulatkan ke atas) di semua ruang — dipakai grafik laporan. */
    public function latestCloseHour(): int
    {
        $max = null;
        foreach ($this->allZoneHours() as $h) {
            $hour = (int) substr($h['close'], 0, 2) + ((int) substr($h['close'], 3, 2) > 0 ? 1 : 0);
            $max  = $max === null ? $hour : max($max, $hour);
        }

        return $max ?? 15;
    }

    /**
     * Ringkasan jam operasional untuk ditampilkan ke pengunjung (dibuat dari config, jadi selalu sinkron).
     * Contoh: ["Senin–Kamis: semua ruang 08.00–15.00", "Jumat: tutup", "Sabtu–Minggu: ...", "Tutup juga ..."]
     */
    public function scheduleLines(): array
    {
        $zones = (array) config('library.zones', []);

        $describe = function (string $type) use ($zones): string {
            $groups = [];
            foreach ($zones as $zone) {
                $h   = $this->zoneHours($zone, $type);
                $key = $h ? str_replace(':', '.', $h['open']) . '–' . str_replace(':', '.', $h['close']) : 'tutup';
                $groups[$key][] = $zone;
            }

            if (count($groups) === 1) {
                $key = array_key_first($groups);

                return $key === 'tutup' ? 'semua ruang tutup' : 'semua ruang ' . $key;
            }

            $parts = [];
            foreach ($groups as $key => $list) {
                if ($key !== 'tutup') {
                    $parts[] = $key . ': ' . implode(', ', $list);
                }
            }
            if (isset($groups['tutup'])) {
                $parts[] = 'tutup: ' . implode(' dan ', $groups['tutup']);
            }

            return implode('; ', $parts);
        };

        return [
            'Senin–Kamis: ' . $describe('weekday'),
            ucfirst($this->closedWeekdayNames()) . ': tutup',
            'Sabtu–Minggu: ' . $describe('weekend'),
            'Tutup juga pada hari libur nasional, cuti bersama, dan tanggal merah lainnya.',
        ];
    }

    /* ---- helper jam operasional (private) ---- */

    private function isLibraryClosed(Carbon $date): bool
    {
        return $this->holidayName($date) !== null || $this->isClosedWeekday($date);
    }

    private function isClosedWeekday(Carbon $date): bool
    {
        return in_array($date->dayOfWeek, array_map('intval', (array) config('library.closed_weekdays', [5])), true);
    }

    private function closedWeekdayNames(): string
    {
        $names = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
        $days  = array_map(fn ($d) => $names[(int) $d] ?? '', (array) config('library.closed_weekdays', [5]));

        return implode(' dan ', array_filter($days)) ?: 'Jumat';
    }

    /** 'weekend' untuk Sabtu & Minggu, 'weekday' untuk hari lainnya. */
    private function dayType(Carbon $date): string
    {
        return in_array($date->dayOfWeek, [0, 6], true) ? 'weekend' : 'weekday';
    }

    /** Jam buka satu ruang untuk jenis hari tertentu, atau null bila ruang itu tutup. */
    private function zoneHours(string $zone, string $type): ?array
    {
        // Kunci zona memuat titik ("R.A."), jadi array dibaca langsung, bukan lewat config('library.zone_hours.xxx').
        $perZone = (array) config('library.zone_hours', []);
        $cfg     = $perZone[$zone] ?? config('library.default_hours', []);
        $h       = $cfg[$type] ?? null;

        return is_array($h) && count($h) === 2 ? ['open' => (string) $h[0], 'close' => (string) $h[1]] : null;
    }

    /** Jangkauan terluas jam buka semua ruang pada jenis hari tertentu; null bila semua ruang tutup. */
    private function widestHours(string $type): ?array
    {
        $open = $close = null;
        foreach ((array) config('library.zones', []) as $zone) {
            $h = $this->zoneHours($zone, $type);
            if (!$h) {
                continue;
            }
            $open  = $open === null || $h['open'] < $open ? $h['open'] : $open;
            $close = $close === null || $h['close'] > $close ? $h['close'] : $close;
        }

        return $open === null ? null : ['open' => $open, 'close' => $close];
    }

    /** Semua pasangan jam buka yang mungkin (setiap ruang × weekday/weekend, yang tidak tutup). */
    private function allZoneHours(): array
    {
        $out = [];
        foreach ((array) config('library.zones', []) as $zone) {
            foreach (['weekday', 'weekend'] as $type) {
                if ($h = $this->zoneHours($zone, $type)) {
                    $out[] = $h;
                }
            }
        }

        return $out;
    }
}

