<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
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

    public function test_guest_cannot_create_booking(): void
    {
        $this->post(route('bookings.store'), [
            'desk_id' => 1,
            'date' => '2026-10-28',
            'start_time' => '09:00',
            'duration' => 60,
            'purpose' => 'membaca',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_authenticated_member_can_create_booking(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk();

        $response = $this->actingAs($user)->post(route('bookings.store'), [
            'desk_id' => $desk->id,
            'date' => '2026-10-28',
            'start_time' => '09:00',
            'duration' => 60,
            'purpose' => 'membaca',
        ]);

        $booking = Booking::where('user_id', $user->id)->first();

        $this->assertNotNull($booking);
        $this->assertSame(Booking::BOOKED, $booking->status);
        $this->assertSame($desk->id, $booking->desk_id);

        $response->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success');
    }

    public function test_booking_request_for_inactive_desk_is_rejected(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk(false);

        $this->actingAs($user)
            ->from(route('bookings.create'))
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'date' => '2026-10-28',
                'start_time' => '09:00',
                'duration' => 60,
                'purpose' => 'membaca',
            ])
            ->assertRedirect(route('bookings.create'))
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_request_with_invalid_data_is_rejected(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk();

        $this->actingAs($user)
            ->post(route('bookings.store'), [
                'desk_id' => $desk->id,
                'date' => '2026-10-28',
                'start_time' => '09:00',
                'duration' => 45,
                'purpose' => 'membaca',
            ])
            ->assertSessionHasErrors('duration');

        $this->assertDatabaseCount('bookings', 0);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Booking Workflow Member',
            'email' => 'workflow-member@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(bool $active = true): Desk
    {
        return Desk::create([
            'code' => 'WORKFLOW-01',
            'name' => 'Meja Workflow Test',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => $active,
        ]);
    }
}
