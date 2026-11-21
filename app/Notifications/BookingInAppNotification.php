<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingInAppNotification extends Notification
{
    use Queueable;

    public function __construct(
        private string $event,
        private string $title,
        private string $message,
        private ?string $url = null,
        private ?int $bookingId = null,
        private ?string $deskCode = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'booking_id' => $this->bookingId,
            'desk_code' => $this->deskCode,
        ];
    }
}
