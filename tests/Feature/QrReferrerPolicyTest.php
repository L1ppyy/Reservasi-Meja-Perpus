<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrReferrerPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function makeMember(): User
    {
        return User::create([
            'name' => 'QR Referrer Test',
            'email' => 'qr-referrer-test@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'LAS-REF',
            'name' => 'Meja LAS-REF',
            'zone' => 'Ruang Baca',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }

    public function test_qr_confirmation_response_has_no_referrer_policy(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();

        $this->actingAs($user)
            ->get(route('checkin.show', $desk->qr_token))
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_qr_checkin_post_response_has_no_referrer_policy(): void
    {
        $user = $this->makeMember();
        $desk = $this->makeDesk();

        $this->actingAs($user)
            ->post(route('checkin.store', $desk->qr_token))
            ->assertRedirect(route('checkin.show', $desk->qr_token))
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_scanner_page_response_has_no_referrer_policy(): void
    {
        $this->actingAs($this->makeMember())
            ->get(route('scan'))
            ->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }
}
