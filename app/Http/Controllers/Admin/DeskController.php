<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeskController extends Controller
{
    public function index()
    {
        $order = array_flip(config('library.zones'));
        $desks = Desk::orderBy('code')->get()
            ->sortBy(fn (Desk $d) => sprintf('%03d-%s', $order[$d->zone] ?? 999, $d->code))->values();

        return view('admin.desks.index', compact('desks'));
    }

    public function create()
    {
        return view('admin.desks.form', ['desk' => new Desk(['capacity' => 1, 'zone' => config('library.zones')[0], 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        Desk::create($this->validated($request));

        return redirect()->route('admin.desks.index')->with('success', 'Meja berhasil ditambahkan. QR Code otomatis dibuat.');
    }

    public function edit(Desk $desk)
    {
        return view('admin.desks.form', compact('desk'));
    }

    public function update(Request $request, Desk $desk)
    {
        $desk->update($this->validated($request, $desk));

        return redirect()->route('admin.desks.index')->with('success', 'Data meja diperbarui.');
    }

    public function toggle(Desk $desk, BookingService $service)
    {
        $service->sync();

        $result = DB::transaction(function () use ($desk, $service) {
            // Samakan urutan lock dengan alur booking/check-in: user -> desk -> booking.
            // Ambil user dari semua booking yang masih memegang meja, lalu kunci berurutan
            // agar proses admin tidak deadlock dengan check-in/pembatalan yang berjalan bersamaan.
            $userIds = Booking::holding()
                ->where('desk_id', $desk->id)
                ->distinct()
                ->orderBy('user_id')
                ->pluck('user_id');

            foreach ($userIds as $userId) {
                User::whereKey($userId)->lockForUpdate()->first();
            }

            $lockedDesk = Desk::whereKey($desk->id)->lockForUpdate()->first();
            if (!$lockedDesk) {
                abort(404);
            }

            if (!$lockedDesk->is_active) {
                $lockedDesk->update(['is_active' => true]);

                return [
                    'active' => true,
                    'code' => $lockedDesk->code,
                    'cancelled' => 0,
                ];
            }

            // Gunakan locking read (current read), bukan exists()/get() biasa.
            // Pada MySQL REPEATABLE READ, query biasa dapat membaca snapshot yang
            // dibuat sebelum check-in selesai. Locking read memastikan status ACTIVE
            // terbaru terlihat setelah lock user dan meja berhasil diperoleh.
            $activeBooking = Booking::where('desk_id', $lockedDesk->id)
                ->where('status', Booking::ACTIVE)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($activeBooking) {
                return [
                    'active' => true,
                    'code' => $lockedDesk->code,
                    'in_use' => true,
                    'cancelled' => 0,
                ];
            }

            // Ambil booking mendatang dengan current read juga, agar tidak
            // membatalkan booking yang baru saja berubah menjadi ACTIVE.
            $future = Booking::where('desk_id', $lockedDesk->id)
                ->where('status', Booking::BOOKED)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($future as $booking) {
                $service->cancel($booking, 'admin', 'Meja dinonaktifkan oleh admin');
            }

            $lockedDesk->update(['is_active' => false]);

            return [
                'active' => false,
                'code' => $lockedDesk->code,
                'cancelled' => $future->count(),
            ];
        }, 3);

        if ($result['in_use'] ?? false) {
            return back()->withErrors(['desk' => "Meja {$result['code']} sedang digunakan. Tunggu sampai sesi selesai."]);
        }

        if ($result['active']) {
            return back()->with('success', "Meja {$result['code']} diaktifkan kembali.");
        }

        return back()->with('success', "Meja {$result['code']} dinonaktifkan." . ($result['cancelled'] ? " {$result['cancelled']} booking mendatang dibatalkan." : ''));
    }

    /**
     * Hapus meja secara permanen dari daftar kelola meja.
     * Memakai soft-delete: baris di database tidak benar-benar dibuang,
     * supaya riwayat booking & laporan untuk meja ini tetap akurat.
     * QR Code meja yang sudah dihapus otomatis tidak berlaku lagi.
     */
    public function destroy(Desk $desk, BookingService $service)
    {
        $service->sync();

        // Samakan urutan lock dengan alur booking/check-in dan toggle:
        // user -> desk -> booking. Ini mencegah penghapusan berjalan bersamaan
        // dengan check-in atau pembuatan booking pada meja yang sama.
        $result = DB::transaction(function () use ($desk, $service) {
            $userIds = Booking::holding()
                ->where('desk_id', $desk->id)
                ->distinct()
                ->orderBy('user_id')
                ->pluck('user_id');

            foreach ($userIds as $userId) {
                User::whereKey($userId)->lockForUpdate()->first();
            }

            $lockedDesk = Desk::whereKey($desk->id)->lockForUpdate()->first();
            if (!$lockedDesk) {
                abort(404);
            }

            // Locking read memastikan check-in yang baru commit terlihat,
            // termasuk pada MySQL dengan isolation REPEATABLE READ.
            $activeBooking = Booking::where('desk_id', $lockedDesk->id)
                ->where('status', Booking::ACTIVE)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($activeBooking) {
                return [
                    'in_use' => true,
                    'code' => $lockedDesk->code,
                    'cancelled' => 0,
                ];
            }

            // Ambil booking mendatang dengan current read, lalu batalkan
            // seluruhnya dalam transaksi yang sama dengan soft-delete meja.
            $future = Booking::where('desk_id', $lockedDesk->id)
                ->where('status', Booking::BOOKED)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($future as $booking) {
                $service->cancel($booking, 'admin', 'Meja dihapus oleh admin');
            }

            $code = $lockedDesk->code;
            $lockedDesk->update(['code' => "{$code}#hapus{$lockedDesk->id}"]);
            $lockedDesk->delete();

            return [
                'in_use' => false,
                'code' => $code,
                'cancelled' => $future->count(),
            ];
        }, 3);

        if ($result['in_use']) {
            return back()->withErrors([
                'desk' => "Meja {$result['code']} sedang digunakan pengunjung. Tunggu sampai sesi selesai sebelum menghapus.",
            ]);
        }

        return redirect()->route('admin.desks.index')->with('success',
            "Meja {$result['code']} berhasil dihapus." . ($result['cancelled'] ? " {$result['cancelled']} booking mendatang dibatalkan." : ''));
    }

    public function qr(Desk $desk)
    {
        return view('admin.desks.qr-sheet', ['desks' => collect([$desk])]);
    }

    public function qrAll()
    {
        return view('admin.desks.qr-sheet', ['desks' => Desk::where('is_active', true)->orderBy('code')->get()]);
    }

    private function validated(Request $request, ?Desk $desk = null): array
    {
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:30', Rule::unique('desks', 'code')->ignore($desk?->id)],
            'name'     => 'required|string|max:100',
            'zone'     => ['required', Rule::in(config('library.zones'))],
            'capacity' => 'required|integer|min:1|max:20',
        ]);

        return $data;
    }
}
