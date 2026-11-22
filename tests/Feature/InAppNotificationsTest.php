<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use App\Notifications\BookingInAppNotification;
use App\Services\BookingService;
use App\Services\InAppNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InAppNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(string $email): User
    {
        return User::create([
            'name' => 'Notification Member',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $user, string $status = Booking::BOOKED): Booking
    {
        $desk = Desk::create([
            'code' => 'LAS-'.random_int(10, 99),
            'name' => 'Meja Uji Notifikasi',
            'zone' => 'Ruang Baca R.A. Lasminingrat',
            'capacity' => 1,
            'is_active' => true,
        ]);

        return Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now()->addHour(),
            'end_at' => now()->addHours(2),
            'status' => $status,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_member_can_view_only_their_own_notifications_and_unread_count(): void
    {
        $member = $this->makeMember('notif-owner@example.test');
        $other = $this->makeMember('notif-other@example.test');
        $booking = $this->makeBooking($member);
        $otherBooking = $this->makeBooking($other);

        app(InAppNotificationService::class)->sendOnce($member, 'booking_created', 'Booking berhasil', 'Booking tersimpan.', $booking);
        app(InAppNotificationService::class)->sendOnce($other, 'booking_created', 'Booking berhasil', 'Booking tersimpan.', $otherBooking);

        $this->actingAs($member)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Booking berhasil');

        $this->get(route('notifications.unread-count'))
            ->assertOk()
            ->assertJson(['count' => 1]);

        $notification = $member->notifications()->first();
        $this->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('bookings.show', $booking));

        $this->get(route('notifications.unread-count'))
            ->assertJson(['count' => 0]);
    }

    public function test_notification_service_does_not_send_the_same_booking_event_twice(): void
    {
        $member = $this->makeMember('notif-dedupe@example.test');
        $booking = $this->makeBooking($member);
        $service = app(InAppNotificationService::class);

        $service->sendOnce($member, 'booking_start_reminder_15', 'Pengingat', 'Mulai sebentar lagi.', $booking);
        $service->sendOnce($member, 'booking_start_reminder_15', 'Pengingat', 'Mulai sebentar lagi.', $booking);

        $this->assertSame(1, $member->notifications()->where('type', BookingInAppNotification::class)->count());
    }

    public function test_notification_service_allows_different_events_and_bookings(): void
    {
        $member = $this->makeMember('notif-multiple@example.test');
        $bookingOne = $this->makeBooking($member);
        $bookingTwo = $this->makeBooking($member);

        $service = app(InAppNotificationService::class);

        $service->sendOnce($member, 'booking_start_reminder_15', 'Pengingat', 'Booking pertama.', $bookingOne);
        $service->sendOnce($member, 'booking_start_reminder_15', 'Pengingat', 'Booking kedua.', $bookingTwo);
        $service->sendOnce($member, 'booking_cancelled', 'Dibatalkan', 'Booking pertama dibatalkan.', $bookingOne);

        $notifications = $member->notifications()
            ->where('type', BookingInAppNotification::class)
            ->get();

        $this->assertCount(3, $notifications);

        $actual = $notifications
            ->map(fn ($notification) => [
                $notification->data['event'],
                $notification->data['booking_id'],
            ])
            ->all();

        $expected = [
            ['booking_start_reminder_15', $bookingOne->id],
            ['booking_start_reminder_15', $bookingTwo->id],
            ['booking_cancelled', $bookingOne->id],
        ];

        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);

    }

    public function test_cancelling_booking_creates_an_in_app_notification(): void
    {
        $member = $this->makeMember('notif-cancel@example.test');
        $booking = $this->makeBooking($member);

        app(BookingService::class)->cancel($booking, 'admin', 'Jadwal berubah');

        $this->assertSame(Booking::CANCELLED, $booking->fresh()->status);
        $this->assertSame(1, $member->notifications()->where('type', BookingInAppNotification::class)->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $member->id,
            'type' => BookingInAppNotification::class,
        ]);
    }

    public function test_booking_reminder_command_sends_start_and_session_end_reminders_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));

        $member = $this->makeMember('notif-reminder@example.test');

        $upcoming = $this->makeBooking($member, Booking::BOOKED);
        $upcoming->update([
            'start_at' => now()->addMinutes(15),
            'end_at' => now()->addMinutes(75),
        ]);

        $active = $this->makeBooking($member, Booking::ACTIVE);
        $active->update([
            'start_at' => now()->subMinutes(45),
            'end_at' => now()->addMinutes(15),
        ]);

        $secondActive = $this->makeBooking($member, Booking::ACTIVE);
        $secondActive->update([
            'start_at' => now()->subMinutes(45),
            'end_at' => now()->addMinutes(15),
        ]);

        $this->artisan('notifications:booking-reminders')->assertExitCode(0);
        $this->artisan('notifications:booking-reminders')->assertExitCode(0);

        $notifications = $member->notifications()
            ->where('type', BookingInAppNotification::class)
            ->get();

        $this->assertCount(3, $notifications);

        $this->assertSame(
            [
                ['booking_start_reminder_15', $upcoming->id],
                ['session_end_reminder_15', $active->id],
                ['session_end_reminder_15', $secondActive->id],
            ],
            $notifications
                ->sortBy(fn ($notification) => $notification->data['booking_id'])
                ->map(fn ($notification) => [
                    $notification->data['event'],
                    $notification->data['booking_id'],
                ])
                ->values()
                ->all(),
        );
    }
}
