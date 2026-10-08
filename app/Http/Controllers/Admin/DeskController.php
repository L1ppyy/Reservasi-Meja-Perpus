<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Desk;
use App\Services\BookingService;
use Illuminate\Http\Request;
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

        if ($desk->is_active) {
            if (Booking::where('desk_id', $desk->id)->where('status', Booking::ACTIVE)->exists()) {
                return back()->withErrors(['desk' => "Meja {$desk->code} sedang digunakan. Tunggu sampai sesi selesai."]);
            }

            // Booking mendatang di meja ini dibatalkan otomatis
            $future = Booking::where('desk_id', $desk->id)->where('status', Booking::BOOKED)->get();
            foreach ($future as $b) {
                $service->cancel($b, 'admin', 'Meja dinonaktifkan oleh admin');
            }
            $desk->update(['is_active' => false]);

            return back()->with('success', "Meja {$desk->code} dinonaktifkan." . ($future->count() ? " {$future->count()} booking mendatang dibatalkan." : ''));
        }

        $desk->update(['is_active' => true]);

        return back()->with('success', "Meja {$desk->code} diaktifkan kembali.");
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

        if (Booking::where('desk_id', $desk->id)->where('status', Booking::ACTIVE)->exists()) {
            return back()->withErrors(['desk' => "Meja {$desk->code} sedang digunakan pengunjung. Tunggu sampai sesi selesai sebelum menghapus."]);
        }

        // Booking mendatang di meja ini dibatalkan otomatis, sama seperti saat nonaktifkan
        $future = Booking::where('desk_id', $desk->id)->where('status', Booking::BOOKED)->get();
        foreach ($future as $b) {
            $service->cancel($b, 'admin', 'Meja dihapus oleh admin');
        }

        $code = $desk->code;

        // Bebaskan kode meja: kolom `code` unik di database, sedangkan baris yang di-soft-delete
        // tetap ada. Tanpa langkah ini, kode lama (mis. "MEJA 01") tidak bisa dipakai lagi oleh
        // meja baru. Riwayat booking & laporan tetap menunjuk ke baris ini lewat id-nya.
        $desk->update(['code' => "{$code}#hapus{$desk->id}"]);
        $desk->delete();

        return redirect()->route('admin.desks.index')->with('success',
            "Meja {$code} berhasil dihapus." . ($future->count() ? " {$future->count()} booking mendatang dibatalkan." : ''));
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
