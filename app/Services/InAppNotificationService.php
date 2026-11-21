<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingInAppNotification;

class InAppNotificationService
{
    public function sendOnce(
        User $user,
        string $event,
        string $title,
        string $message,
        ?Booking $booking = null,
    ): void {
        $alreadySent = $user->notifications()
            ->where('type', BookingInAppNotification::class)
            ->where('data->event', $event)
            ->when($booking, fn ($query) => $query->where('data->booking_id', $booking->id))
            ->exists();

        if ($alreadySent) {
            return;
        }

        $booking?->loadMissing('desk');
        $user->notify(new BookingInAppNotification(
            $event,
            $title,
            $message,
            $booking ? route('bookings.show', $booking) : route('notifications.index'),
            $booking?->id,
            $booking?->desk?->code,
        ));
    }
}
