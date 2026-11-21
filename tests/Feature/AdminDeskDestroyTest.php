<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDeskDestroyTest extends TestCase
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

    public function test_admin_deletes_desk_and_cancels_future_bookings_in_one_operation(): void
    {
        $admin = $this->makeUser('admin', 'admin-destroy@example.test');
        $member = $this->makeUser('member', 'member-destroy@example.test');
        $originalCode = 'D' . str_repeat('X', 29); // Batas validasi kode meja: 30 karakter.
        $desk = $this->makeDesk($originalCode);
        $booking = $this->makeBooking($member, $desk, Booking::BOOKED);

        $this->actingAs($admin)
            ->delete(route('admin.desks.destroy', $desk))
            ->assertRedirect(route('admin.desks.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('desks', ['id' => $desk->id]);
        $releasedDesk = Desk::withTrashed()->findOrFail($desk->id);
        $this->assertLessThanOrEqual(30, strlen($releasedDesk->code));
        $this->assertSame(Booking::CANCELLED, $booking->fresh()->status);
        $this->assertSame('admin', $booking->fresh()->cancelled_by);
        $this->assertSame('Meja dihapus oleh admin', $booking->fresh()->cancel_reason);

        // Kode meja lama tetap dapat dipakai oleh meja baru karena kode pada
        // baris soft-delete dibebaskan di dalam transaksi penghapusan.
        $replacement = $this->makeDesk($originalCode);
        $this->assertSame($originalCode, $replacement->code);
    }

    public function test_admin_cannot_delete_desk_while_a_session_is_active(): void
    {
        $admin = $this->makeUser('admin', 'admin-active-destroy@example.test');
        $member = $this->makeUser('member', 'member-active-destroy@example.test');
        $futureMember = $this->makeUser('member', 'member-future-destroy@example.test');
        $desk = $this->makeDesk();
        $activeBooking = $this->makeBooking($member, $desk, Booking::ACTIVE);
        $futureBooking = $this->makeBooking($futureMember, $desk, Booking::BOOKED);

        $this->actingAs($admin)
            ->delete(route('admin.desks.destroy', $desk))
            ->assertRedirect()
            ->assertSessionHasErrors('desk');

        $this->assertDatabaseHas('desks', [
            'id' => $desk->id,
            'deleted_at' => null,
        ]);
        $this->assertSame(Booking::ACTIVE, $activeBooking->fresh()->status);
        $this->assertSame(Booking::BOOKED, $futureBooking->fresh()->status);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Destroy Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $code = 'DESTROY-01'): Desk
    {
        return Desk::create([
            'code' => $code,
            'name' => 'Meja Destroy Test',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    private function makeBooking(User $user, Desk $desk, string $status): Booking
    {
        $active = $status === Booking::ACTIVE;

        return Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse($active ? '2026-10-28 08:00:00' : '2026-10-28 11:00:00'),
            'end_at' => Carbon::parse($active ? '2026-10-28 10:00:00' : '2026-10-28 12:00:00'),
            'purpose' => 'membaca',
            'status' => $status,
            'checked_in_at' => $active ? Carbon::parse('2026-10-28 07:55:00') : null,
        ]);
    }
}
