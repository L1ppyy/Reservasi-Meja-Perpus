<?php

namespace Tests\Feature;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-28 07:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_booking_is_created_for_valid_operating_hours(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk();
        $start = Carbon::parse('2026-10-28 09:00:00'); // Rabu

        $booking = app(BookingService::class)->create($user, $desk, $start, 60, 'membaca');

        $this->assertSame(Booking::BOOKED, $booking->status);
        $this->assertSame('2026-10-28 10:00:00', $booking->end_at->format('Y-m-d H:i:s'));
    }

    public function test_booking_is_rejected_on_friday_when_library_is_closed(): void
    {
        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('Perpustakaan tutup setiap hari Jumat.');

        app(BookingService::class)->create(
            $this->makeUser(),
            $this->makeDesk(),
            Carbon::parse('2026-10-30 09:00:00'), // Jumat
            60,
            'membaca'
        );
    }

    public function test_weekend_booking_can_use_weekend_closing_time(): void
    {
        $booking = app(BookingService::class)->create(
            $this->makeUser(),
            $this->makeDesk('Ruang Baca Saleh Danasmita'),   // satu-satunya ruang yang buka sampai 20:00 di akhir pekan
            Carbon::parse('2026-10-31 18:00:00'), // Sabtu, tutup 20:00
            120,
            'membaca'
        );

        $this->assertSame('2026-10-31 20:00:00', $booking->end_at->format('Y-m-d H:i:s'));
    }

    public function test_overlapping_booking_for_same_desk_is_rejected(): void
    {
        $service = app(BookingService::class);
        $user1 = $this->makeUser('first@example.test');
        $user2 = $this->makeUser('second@example.test');
        $desk = $this->makeDesk();
        $start = Carbon::parse('2026-10-28 09:00:00');

        $service->create($user1, $desk, $start, 60, 'membaca');

        try {
            $service->create($user2, $desk, $start->copy()->addMinutes(30), 60, 'belajar');
            $this->fail('Booking yang bertabrakan seharusnya ditolak.');
        } catch (BookingException $exception) {
            $this->assertStringContainsString('Jadwal bentrok', $exception->getMessage());
        }
    }

	
public function test_booking_is_rejected_for_inactive_desk(): void
{
    $user = $this->makeUser();
    $desk = $this->makeDesk();
    $desk->update(['is_active' => false]);

    try {
        app(BookingService::class)->create(
            $user,
            $desk,
            Carbon::parse('2026-10-28 09:00:00'),
            60,
            'membaca'
        );

        $this->fail('Booking pada meja nonaktif seharusnya ditolak.');
    } catch (BookingException $exception) {
        $this->assertSame('Meja ini sedang dinonaktifkan.', $exception->getMessage());
    }
}

public function test_user_cannot_create_overlapping_booking_on_another_desk(): void
{
    $service = app(BookingService::class);
    $user = $this->makeUser();
    $firstDesk = $this->makeDesk();
    $secondDesk = $this->makeDesk();
    $start = Carbon::parse('2026-10-28 09:00:00');

    $service->create($user, $firstDesk, $start, 60, 'membaca');

    try {
        $service->create(
            $user,
            $secondDesk,
            $start->copy()->addMinutes(30),
            60,
            'belajar'
        );

        $this->fail('Booking pengguna yang bertabrakan di meja berbeda seharusnya ditolak.');
    } catch (BookingException $exception) {
        $this->assertSame(
            'Anda sudah punya booking lain yang bertabrakan dengan jam ini.',
            $exception->getMessage()
        );
    }
}

public function test_user_cannot_exceed_maximum_active_bookings(): void
{
    $service = app(BookingService::class);
    $user = $this->makeUser();
    $start = Carbon::parse('2026-10-28 09:00:00');

    $firstBooking = $service->create(
        $user,
        $this->makeDesk(),
        $start,
        60,
        'membaca'
    );

    $secondBooking = $service->create(
        $user,
        $this->makeDesk(),
        $start->copy()->addHours(2),
        60,
        'belajar'
    );

    $this->assertSame(Booking::BOOKED, $firstBooking->status);
    $this->assertSame(Booking::BOOKED, $secondBooking->status);

    try {
        $service->create(
            $user,
            $this->makeDesk(),
            $start->copy()->addHours(4),
            60,
            'membaca'
        );

        $this->fail('Booking ketiga seharusnya ditolak karena batas maksimal telah tercapai.');
    } catch (BookingException $exception) {
        $this->assertStringContainsString('Batas booking aktif tercapai', $exception->getMessage());
    }
}

public function test_booking_beyond_maximum_advance_days_is_rejected(): void
{
    $this->expectException(BookingException::class);
    $this->expectExceptionMessage('Booking hanya bisa dibuat maksimal 7 hari ke depan.');

    app(BookingService::class)->create(
        $this->makeUser(),
        $this->makeDesk(),
        Carbon::parse('2026-11-05 09:00:00'),
        60,
        'membaca'
    );
}


    public function test_sync_marks_late_booking_as_no_show(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($user, $desk, [
            'start_at' => Carbon::parse('2026-10-28 06:30:00'),
            'end_at' => Carbon::parse('2026-10-28 07:30:00'),
            'status' => Booking::BOOKED,
        ]);

        app(BookingService::class)->sync();

        $this->assertSame(Booking::NO_SHOW, $booking->fresh()->status);
    }

    public function test_sync_completes_expired_active_booking_and_sets_checkout_time(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk();
        $end = Carbon::parse('2026-10-28 06:45:00');
        $booking = $this->makeBooking($user, $desk, [
            'start_at' => Carbon::parse('2026-10-28 05:45:00'),
            'end_at' => $end,
            'status' => Booking::ACTIVE,
            'checked_in_at' => Carbon::parse('2026-10-28 05:50:00'),
        ]);

        app(BookingService::class)->sync();
        $booking->refresh();

        $this->assertSame(Booking::COMPLETED, $booking->status);
        $this->assertSame($end->format('Y-m-d H:i:s'), $booking->checked_out_at->format('Y-m-d H:i:s'));
    }

    public function test_extension_is_rejected_when_it_overlaps_another_booking_owned_by_same_user(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-28 10:00:00'));

        $user = $this->makeUser();
        $activeDesk = $this->makeDesk();
        $otherDesk = $this->makeDesk();

        $activeBooking = $this->makeBooking($user, $activeDesk, [
            'start_at' => Carbon::parse('2026-10-28 09:00:00'),
            'end_at' => Carbon::parse('2026-10-28 11:00:00'),
            'status' => Booking::ACTIVE,
            'checked_in_at' => Carbon::parse('2026-10-28 09:00:00'),
        ]);

        $this->makeBooking($user, $otherDesk, [
            'start_at' => Carbon::parse('2026-10-28 11:00:00'),
            'end_at' => Carbon::parse('2026-10-28 12:00:00'),
            'status' => Booking::BOOKED,
        ]);

        try {
            app(BookingService::class)->extend($activeBooking, 30);
            $this->fail('Perpanjangan yang bertabrakan dengan booking pengguna sendiri seharusnya ditolak.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('booking lain yang bertabrakan', $e->getMessage());
        }

        $this->assertSame('2026-10-28 11:00:00', $activeBooking->fresh()->end_at->format('Y-m-d H:i:s'));
    }

    public function test_extension_is_allowed_when_it_does_not_overlap_another_booking_owned_by_same_user(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-28 10:00:00'));

        $user = $this->makeUser();
        $activeDesk = $this->makeDesk();
        $otherDesk = $this->makeDesk();

        $activeBooking = $this->makeBooking($user, $activeDesk, [
            'start_at' => Carbon::parse('2026-10-28 09:00:00'),
            'end_at' => Carbon::parse('2026-10-28 11:00:00'),
            'status' => Booking::ACTIVE,
            'checked_in_at' => Carbon::parse('2026-10-28 09:00:00'),
        ]);

        $this->makeBooking($user, $otherDesk, [
            'start_at' => Carbon::parse('2026-10-28 12:00:00'),
            'end_at' => Carbon::parse('2026-10-28 13:00:00'),
            'status' => Booking::BOOKED,
        ]);

        $extended = app(BookingService::class)->extend($activeBooking, 30);

        $this->assertSame('2026-10-28 11:30:00', $extended->fresh()->end_at->format('Y-m-d H:i:s'));
        $this->assertSame(30, $extended->fresh()->extended_minutes);
    }

    private function makeUser(string $email = 'member@example.test'): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => 'Test Member ' . $counter,
            'email' => $counter === 1 ? $email : str_replace('@', $counter . '@', $email),
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $zone = 'Ruang Referensi'): Desk
    {
        static $counter = 0;
        $counter++;

        return Desk::create([
            'code' => sprintf('TEST-%02d', $counter),
            'name' => 'Meja Test ' . $counter,
            'zone' => $zone,
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $user, Desk $desk, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse('2026-10-28 09:00:00'),
            'end_at' => Carbon::parse('2026-10-28 10:00:00'),
            'purpose' => 'membaca',
            'status' => Booking::BOOKED,
        ], $overrides));
    }
}
