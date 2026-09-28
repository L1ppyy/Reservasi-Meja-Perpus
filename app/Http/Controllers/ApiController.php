<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Desk;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ApiController extends Controller
{
    public function __construct(private BookingService $service)
    {
    }

    public function deskStatus()
    {
        return response()->json($this->service->boardPayload(auth()->user()->isAdmin()));
    }

    public function slots(Request $request, Desk $desk)
    {
        $data = $request->validate([
            'date'     => 'required|date_format:Y-m-d',
            'duration' => ['required', 'integer', Rule::in(config('library.durations'))],
        ]);

        $slots = $this->service->slots($desk, Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay(), (int) $data['duration'], $request->user());

        return response()->json([
            'open'   => config('library.open_time'),
            'close'  => config('library.close_time'),
            'closed' => empty($slots),
            'slots'  => $slots,
        ]);
    }

    /** Sesi aktif milik pengguna — dipakai countdown & notifikasi di semua halaman. */
    public function myActive()
    {
        $this->service->sync();

        $b = Booking::with('desk')->where('user_id', auth()->id())->where('status', Booking::ACTIVE)->first();

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'active'      => $b ? [
                'id'     => $b->id,
                'desk'   => $b->desk->code,
                'end_at' => $b->end_at->toIso8601String(),
                'url'    => route('bookings.show', $b),
            ] : null,
        ]);
    }
}
