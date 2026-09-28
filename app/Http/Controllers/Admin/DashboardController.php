<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Desk;
use App\Services\BookingService;

class DashboardController extends Controller
{
    public function index(BookingService $service)
    {
        $board = collect($service->boardPayload(true)['desks']);

        $todayBookings = Booking::with(['desk', 'user'])
            ->whereDate('start_at', today())
            ->orderBy('start_at')->get();

        $stats = [
            'total'     => Desk::where('is_active', true)->count(),
            'in_use'    => $board->whereIn('status', ['in_use', 'almost'])->count(),
            'available' => $board->where('status', 'available')->count(),
            'booked'    => $board->where('status', 'booked')->count(),
            'today'     => $todayBookings->whereNotIn('status', [Booking::CANCELLED, Booking::NO_SHOW])->count(),
        ];

        // Penggunaan meja hari ini (menit terpakai per meja)
        $usage = $todayBookings->whereIn('status', [Booking::ACTIVE, Booking::COMPLETED])
            ->groupBy('desk_id')
            ->map(fn ($rows) => [
                'code'     => $rows->first()->desk->code,
                'sessions' => $rows->count(),
                'minutes'  => $rows->sum(fn ($b) => $b->used_minutes),
            ])
            ->sortByDesc('minutes')->values();

        $upcoming = $todayBookings->whereIn('status', [Booking::BOOKED, Booking::ACTIVE])->take(10);

        return view('admin.dashboard', compact('stats', 'usage', 'upcoming'));
    }
}
