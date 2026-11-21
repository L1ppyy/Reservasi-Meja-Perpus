<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDeskToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-28 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_deactivating_desk_cancels_future_bookings_atomically(): void
    {
        $admin = $this->makeUser('admin', 'admin-desk@example.test');
        $member = $this->makeUser('member', 'member-desk@example.test');
        $desk = $this->makeDesk();
        $booking = $this->makeBooking($member, $desk, Booking::BOOKED);

        $this->actingAs($admin)
            ->post(route('admin.desks.toggle', $desk))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($desk->fresh()->is_active);
        $this->assertSame(Booking::CANCELLED, $booking->fresh()->status);
        $this->assertSame('admin', $booking->fresh()->cancelled_by);
    }

    public function test_admin_cannot_deactivate_desk_while_session_is_active(): void
    {
        $admin = $this->makeUser('admin', 'admin-active-desk@example.test');
        $member = $this->makeUser('member', 'member-active-desk@example.test');
        $desk = $this->makeDesk();
        $this->makeBooking($member, $desk, Booking::ACTIVE);

        $this->actingAs($admin)
            ->post(route('admin.desks.toggle', $desk))
            ->assertRedirect()
            ->assertSessionHasErrors('desk');

        $this->assertTrue($desk->fresh()->is_active);
    }

    public function test_admin_can_reactivate_inactive_desk(): void
    {
        $admin = $this->makeUser('admin', 'admin-reactivate@example.test');
        $desk = $this->makeDesk(false);

        $this->actingAs($admin)
            ->post(route('admin.desks.toggle', $desk))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($desk->fresh()->is_active);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDesk(bool $active = true): Desk
    {
        return Desk::create([
            'code' => 'TOGGLE-01',
            'name' => 'Meja Toggle Test',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => $active,
        ]);
    }

    private function makeBooking(User $user, Desk $desk, string $status): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse('2026-10-28 09:00:00'),
            'end_at' => Carbon::parse('2026-10-28 10:00:00'),
            'purpose' => 'membaca',
            'status' => $status,
            'checked_in_at' => $status === Booking::ACTIVE ? Carbon::parse('2026-10-28 07:55:00') : null,
        ]);
    }
}
