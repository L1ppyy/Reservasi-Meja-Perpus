<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\InAppNotificationService;
use Illuminate\Console\Command;

class SendBookingReminders extends Command
{
    protected $signature = 'notifications:booking-reminders';

    protected $description = 'Kirim pengingat booking dan sesi melalui pusat notifikasi aplikasi';

    public function handle(InAppNotificationService $notifications): int
    {
        $now = now();

        // Jendela satu menit agar scheduler per menit tidak mengirim pengingat berulang.
        $upcoming = Booking::with(['user', 'desk'])
            ->where('status', Booking::BOOKED)
            ->where('start_at', '>', $now->copy()->addMinutes(14))
            ->where('start_at', '<=', $now->copy()->addMinutes(15))
            ->get();

        foreach ($upcoming as $booking) {
            $notifications->sendOnce(
                $booking->user,
                'booking_start_reminder_15',
                'Booking dimulai 15 menit lagi',
                'Booking Anda di meja ' . $booking->desk->code . ' dimulai pukul ' . $booking->start_at->format('H:i') . '. Bersiaplah menuju meja dan lakukan check-in dengan QR.',
                $booking,
            );
        }

        foreach ([15, 5] as $minutes) {
            $ending = Booking::with(['user', 'desk'])
                ->where('status', Booking::ACTIVE)
                ->where('end_at', '>', $now->copy()->addMinutes($minutes - 1))
                ->where('end_at', '<=', $now->copy()->addMinutes($minutes))
                ->get();

            foreach ($ending as $booking) {
                $notifications->sendOnce(
                    $booking->user,
                    'session_end_reminder_' . $minutes,
                    'Sesi berakhir ' . $minutes . ' menit lagi',
                    'Waktu penggunaan meja ' . $booking->desk->code . ' akan berakhir pukul ' . $booking->end_at->format('H:i') . '. Silakan rapikan barang atau perpanjang sesi jika tersedia.',
                    $booking,
                );
            }
        }

        $this->info('Pengingat booking diperiksa dan dikirim bila diperlukan.');

        return self::SUCCESS;
    }
}
