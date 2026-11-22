<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingInAppNotification;
use Illuminate\Support\Facades\DB;

class InAppNotificationService
{
    public function sendOnce(
        User $user,
        string $event,
        string $title,
        string $message,
        ?Booking $booking = null,
    ): void {
        DB::transaction(function () use ($user, $event, $title, $message, $booking) {
            // Serialisasi pengiriman notifikasi untuk pengguna yang sama.
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedUser) {
                return;
            }

            $alreadySent = $lockedUser->notifications()
                ->where('type', BookingInAppNotification::class)
                ->where('data->event', $event)
                ->when(
                    $booking,
                    fn ($query) => $query->where('data->booking_id', $booking->id),
                )
                ->exists();

            if ($alreadySent) {
                return;
            }

            $booking?->loadMissing('desk');

            $lockedUser->notify(new BookingInAppNotification(
                $event,
                $title,
                $message,
                $booking ? route('bookings.show', $booking) : route('notifications.index'),
                $booking?->id,
                $booking?->desk?->code,
            ));
        }, 3);
    }
}
