<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QrCacheProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-19 10:00:00', 'Asia/Jakarta'));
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
            'name' => 'QR Cache Test ' . $counter,
            'email' => 'qr-cache-test-' . $counter . '@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'LAS-CACHE',
            'name' => 'Meja LAS-CACHE',
            'zone' => 'Ruang Baca',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    private function assertNoStoreHeaders($response): void
    {
        // Header directives are semantically a set; middleware/framework may reorder them.
        $directives = collect(explode(',', (string) $response->headers->get('Cache-Control')))
            ->map(fn ($directive) => strtolower(trim($directive)))
            ->sort()
            ->values()
            ->all();

        $expected = collect([
            'no-store',
            'private',
            'max-age=0',
            'must-revalidate',
        ])->sort()->values()->all();

        $this->assertSame($expected, $directives, 'Cache-Control must contain all no-store directives.');
        $response->assertHeader('Pragma', 'no-cache');
        $response->assertHeader('Expires', '0');
    }

    public function test_scanner_page_has_no_store_headers(): void
    {
        $response = $this->actingAs($this->makeMember())->get(route('scan'));

        $response->assertOk();
        $this->assertNoStoreHeaders($response);
    }

    public function test_qr_confirmation_page_has_no_store_headers(): void
    {
        $desk = $this->makeDesk();

        $response = $this->actingAs($this->makeMember())
            ->get(route('checkin.show', $desk->qr_token));

        $response->assertOk();
        $this->assertNoStoreHeaders($response);
    }

    public function test_qr_checkin_post_response_has_no_store_headers(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();

        $booking = Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ]);

        $response = $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token));

        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertNoStoreHeaders($response);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::ACTIVE,
        ]);
    }
}
