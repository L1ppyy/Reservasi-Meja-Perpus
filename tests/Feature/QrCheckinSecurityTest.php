<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QrCheckinSecurityTest extends TestCase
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

    private function makeMember(string $suffix): User
    {
        return User::create([
            'name' => 'QR Security ' . $suffix,
            'email' => 'qr-security-' . $suffix . '@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $code): Desk
    {
        return Desk::create([
            'code' => $code,
            'name' => 'Meja ' . $code,
            'zone' => 'Ruang Baca',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $user, Desk $desk, array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ], $overrides));
    }

    public function test_unknown_qr_token_returns_not_found(): void
    {
        $user = $this->makeMember('unknown-token');

        $this->actingAs($user)
            ->get('/checkin/token-yang-tidak-terdaftar')
            ->assertRedirect(route('scan'))
            ->assertSessionHas('qr_error');
    }

    public function test_member_cannot_check_in_using_another_members_booking(): void
    {
        $owner = $this->makeMember('owner');
        $otherMember = $this->makeMember('other');
        $desk = $this->makeDesk('LAS-OWN');
        $booking = $this->makeBooking($owner, $desk);

        $this->actingAs($otherMember)
            ->get(route('checkin.show', $desk->qr_token))
            ->assertOk()
            ->assertViewHas('booking', null)
            ->assertViewHas('error');

        $this->actingAs($otherMember)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'user_id' => $owner->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_member_blocked_by_no_show_cannot_check_in(): void
    {
        $user = $this->makeMember('blocked');
        $user->forceFill(['booking_blocked_until' => now()->addDays(7)])->save();
        $desk = $this->makeDesk('LAS-BLOCK');
        $booking = $this->makeBooking($user, $desk);

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_check_in_is_rejected_before_early_checkin_window(): void
    {
        $user = $this->makeMember('too-early');
        $desk = $this->makeDesk('LAS-EARLY');
        $booking = $this->makeBooking($user, $desk, [
            'start_at' => now()->addMinutes(30),
            'end_at' => now()->addMinutes(150),
        ]);

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_member_with_active_session_at_another_desk_cannot_check_in_again(): void
    {
        $user = $this->makeMember('active-elsewhere');
        $activeDesk = $this->makeDesk('LAS-ACTIVE');
        $targetDesk = $this->makeDesk('LAS-TARGET');
        $activeBooking = $this->makeBooking($user, $activeDesk, [
            'status' => Booking::ACTIVE,
            'checked_in_at' => now(),
        ]);
        $targetBooking = $this->makeBooking($user, $targetDesk);

        $this->actingAs($user)
            ->post(route('checkin.store', $targetDesk->qr_token))
            ->assertRedirect(route('checkin.show', $targetDesk->qr_token))
            ->assertSessionHasErrors('booking');

        $this->assertSame(Booking::ACTIVE, $activeBooking->fresh()->status);
        $this->assertSame(Booking::BOOKED, $targetBooking->fresh()->status);
        $this->assertNull($targetBooking->fresh()->checked_in_at);
    }
}
