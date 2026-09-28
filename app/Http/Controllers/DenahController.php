<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingService;

class DenahController extends Controller
{
    public function index(BookingService $service)
    {
        $payload = $service->boardPayload(false);

        $mine = Booking::with('desk')->holding()
            ->where('user_id', auth()->id())
            ->where('end_at', '>', now())
            ->orderBy('start_at')->get();

        return view('member.denah', compact('payload', 'mine'));
    }
}
