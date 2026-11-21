<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QrCheckinFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-18 10:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function makeMember(): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => 'QR Test Member ' . $counter,
            'email' => 'qr-test-member-' . $counter . '@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $code = 'LAS-01', bool $active = true): Desk
    {
        return Desk::create([
            'code' => $code,
            'name' => 'Meja ' . $code,
            'zone' => 'Ruang Baca R.A. Lasminingrat',
            'capacity' => 1,
            'is_active' => $active,
        ]);
    }

    private function makeBooking(User $user, Desk $desk): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ]);
    }

    public function test_scan_page_requires_login(): void
    {
        $this->get(route('scan'))->assertRedirect(route('login'));
    }

    public function test_valid_qr_shows_confirmation_without_checking_in_automatically(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($user, $desk);

        $this->actingAs($user)
            ->get(route('checkin.show', $desk->qr_token))
            ->assertOk()
            ->assertViewIs('member.checkin.confirm')
            ->assertViewHas('booking', fn ($found) => $found->id === $booking->id);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_qr_for_another_desk_cannot_check_in_member_booking(): void
    {
        $user = $this->makeMember();
        $reservedDesk = $this->makeDesk('LAS-01');
        $scannedDesk = $this->makeDesk('LAS-02');
        $booking = $this->makeBooking($user, $reservedDesk);

        $this->actingAs($user)
            ->get(route('checkin.show', $scannedDesk->qr_token))
            ->assertOk()
            ->assertViewHas('booking', null)
            ->assertViewHas('error');

        $this->actingAs($user)
            ->post(route('checkin.store', $scannedDesk->qr_token))
            ->assertRedirect(route('checkin.show', $scannedDesk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_member_must_confirm_before_booking_becomes_active(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($user, $desk);

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::ACTIVE,
        ]);
        $this->assertNotNull($booking->fresh()->checked_in_at);
    }

    public function test_same_booking_cannot_be_checked_in_twice(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($user, $desk);

        $this->actingAs($user)->post(route('checkin.store', $desk->qr_token));
        $firstCheckinAt = $booking->fresh()->checked_in_at;

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertSame(Booking::ACTIVE, $booking->fresh()->status);
        $this->assertEquals($firstCheckinAt, $booking->fresh()->checked_in_at);
    }

    public function test_inactive_desk_qr_is_rejected(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk('LAS-01', false);
        $this->makeBooking($user, $desk);

        $this->actingAs($user)
            ->get(route('checkin.show', $desk->qr_token))
            ->assertOk()
            ->assertViewHas('booking', null)
            ->assertViewHas('error');

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertSessionHasErrors('booking');
    }
}
