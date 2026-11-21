<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDeskSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_slots_api_rejects_inactive_desk(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk(false);

        $this->actingAs($user)
            ->getJson('/api/desks/' . $desk->id . '/slots' . '?date=2026-11-18&duration=60')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Meja ini sedang dinonaktifkan dan tidak tersedia untuk booking.')
            ->assertJsonMissingPath('slots');
    }

    public function test_slots_api_still_returns_slots_for_active_desk(): void
    {
        $user = $this->makeUser();
        $desk = $this->makeDesk(true);

        $this->actingAs($user)
            ->getJson('/api/desks/' . $desk->id . '/slots' . '?date=2026-11-18&duration=60')
            ->assertOk()
            ->assertJsonStructure(['open', 'close', 'closed', 'slots']);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'API Test Member',
            'email' => 'api-test-member@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(bool $active): Desk
    {
        return Desk::create([
            'code' => 'API-' . ($active ? 'ACTIVE' : 'INACTIVE'),
            'name' => 'Meja API Test',
            'zone' => config('library.zones.0'),
            'capacity' => 1,
            'is_active' => $active,
        ]);
    }
}
