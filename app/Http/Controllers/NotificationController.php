<?php

namespace App\Http\Controllers;

use App\Notifications\BookingInAppNotification;
use App\Models\Booking;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->where('type', BookingInAppNotification::class)
            ->latest()
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function unreadCount(Request $request)
    {
        return response()->json(['count' => $request->user()->unreadNotifications()
            ->where('type', BookingInAppNotification::class)->count()]);
    }

    public function read(Request $request, string $notification)
    {
        $item = $request->user()->notifications()
            ->where('type', BookingInAppNotification::class)
            ->whereKey($notification)
            ->firstOrFail();

        $item->markAsRead();
        $bookingId = data_get($item->data, 'booking_id');
        $booking = $bookingId
            ? Booking::where('user_id', $request->user()->id)->find($bookingId)
            : null;

        return $booking
            ? redirect()->route('bookings.show', $booking)
            : redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()
            ->where('type', BookingInAppNotification::class)
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }
}
