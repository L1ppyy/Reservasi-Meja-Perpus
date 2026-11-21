<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QrCheckinEndpointThrottleTest extends TestCase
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
        return User::create([
            'name' => 'QR Throttle Member',
            'email' => 'qr-throttle-member@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'THR-01',
            'name' => 'Meja THR-01',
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
            'start_at' => now(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ]);
    }

    public function test_confirmation_endpoint_is_rate_limited_to_30_requests_per_minute(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $this->makeBooking($user, $desk);

        $this->actingAs($user);

        for ($i = 0; $i < 30; $i++) {
            $this->get(route('checkin.show', $desk->qr_token))->assertOk();
        }

        $this->get(route('checkin.show', $desk->qr_token))->assertTooManyRequests();
    }

    public function test_checkin_confirmation_post_is_rate_limited_to_5_requests_per_minute(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();
        $this->makeBooking($user, $desk);

        $this->actingAs($user);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('checkin.store', $desk->qr_token));
        }

        $this->post(route('checkin.store', $desk->qr_token))->assertTooManyRequests();
    }
}
