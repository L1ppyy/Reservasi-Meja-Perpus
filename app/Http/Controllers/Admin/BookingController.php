<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request, BookingService $service)
    {
        $service->sync();

        // Default: booking hari ini. Kosongkan tanggal untuk melihat semua.
        $date = $request->has('date') ? $request->input('date') : today()->toDateString();

        $bookings = Booking::with(['desk', 'user'])
            ->when($date, fn ($q) => $q->whereDate('start_at', $date))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('code', 'like', $term)
                      ->orWhereHas('desk', fn ($d) => $d->where('code', 'like', $term))
                      ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('member_id', 'like', $term));
                });
            })
            ->orderByDesc('start_at')
            ->paginate(20)->withQueryString();

        return view('admin.bookings.index', compact('bookings', 'date'));
    }

    public function cancel(Request $request, Booking $booking, BookingService $service)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:150']);

        try {
            $service->cancel($booking, 'admin', $data['reason'] ?? 'Dibatalkan admin');
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', "Booking {$booking->code} dibatalkan.");
    }
}
