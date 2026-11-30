<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\Desk;
use App\Services\BookingService;

class CheckinController extends Controller
{
    public function __construct(private BookingService $service)
    {
    }

    /** Halaman scanner kamera (di dalam aplikasi). */
    public function scan()
    {
        return view('member.checkin.scan');
    }

    /** Dibuka saat QR di meja dipindai: tampilkan konfirmasi, belum mengubah data. */
    public function show(string $token)
    {
        $desk = Desk::where('qr_token', $token)->first();

        if (!$desk) {
            return redirect()->route('scan')
                ->with('qr_error', 'QR tidak dikenali. Pastikan Anda memindai QR meja resmi perpustakaan.');
        }

        try {
            $booking = $this->service->findCheckinBooking(auth()->user(), $desk);
            $error = null;
        } catch (BookingException $e) {
            $booking = null;
            $error = $e->getMessage();
        }

        return view('member.checkin.confirm', compact('desk', 'booking', 'error', 'token'));
    }

    public function store(string $token)
    {
        $desk = Desk::where('qr_token', $token)->first();

        if (!$desk) {
            return redirect()->route('scan')
                ->with('qr_error', 'QR tidak dikenali. Pastikan Anda memindai QR meja resmi perpustakaan.');
        }

        try {
            $booking = $this->service->checkIn(auth()->user(), $desk);
        } catch (BookingException $e) {
            return redirect()->route('checkin.show', $token)
                ->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Check-in berhasil! Waktu Anda mulai berjalan.');
    }
}