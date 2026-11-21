<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrSessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(string $suffix = 'one'): User
    {
        return User::create([
            'name' => 'QR Session Member',
            'email' => 'qr-session-' . $suffix . '@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'LAS-SESSION',
            'name' => 'Meja LAS-SESSION',
            'zone' => 'Ruang Baca',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $user, Desk $desk): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now()->subMinute(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ]);
    }

    public function test_logout_ends_authenticated_session_and_blocks_qr_pages(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $this->makeBooking($user, $desk);

        $this->actingAs($user)
            ->withSession(['qr_session_marker' => 'must-not-survive-logout'])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('qr_session_marker');

        $this->get(route('scan'))
            ->assertRedirect(route('login'));

        $this->get(route('checkin.show', $desk->qr_token))
            ->assertRedirect(route('login'));

        $this->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_check_in_using_a_valid_qr_token(): void
    {
        $user = $this->makeMember('guest-attempt');
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($user, $desk);

        $this->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::BOOKED,
            'checked_in_at' => null,
        ]);
    }

    public function test_deactivated_account_is_logged_out_and_cannot_reopen_qr_pages(): void
    {
        $user = $this->makeMember('deactivated');
        $desk = $this->makeDesk();
        $this->makeBooking($user, $desk);

        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)
            ->get(route('checkin.show', $desk->qr_token))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->get(route('scan'))
            ->assertRedirect(route('login'));
    }
}
