<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrDeskLifecycleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $suffix): User
    {
        return User::create([
            'name' => ucfirst($role) . ' QR Lifecycle',
            'email' => "qr-lifecycle-{$suffix}@example.test",
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $code, bool $active = true): Desk
    {
        return Desk::create([
            'code' => $code,
            'name' => 'Meja ' . $code,
            'zone' => config('library.zones')[0],
            'capacity' => 1,
            'is_active' => $active,
        ]);
    }

    public function test_each_new_desk_receives_a_distinct_qr_token(): void
    {
        $first = $this->makeDesk('QR-LIFE-01');
        $second = $this->makeDesk('QR-LIFE-02');

        $this->assertNotEmpty($first->qr_token);
        $this->assertNotEmpty($second->qr_token);
        $this->assertNotSame($first->qr_token, $second->qr_token);
        $this->assertSame(32, strlen($first->qr_token));
        $this->assertSame(32, strlen($second->qr_token));
    }

    public function test_qr_token_remains_unchanged_when_desk_details_are_updated(): void
    {
        $desk = $this->makeDesk('QR-LIFE-EDIT');
        $originalToken = $desk->qr_token;

        $desk->update([
            'name' => 'Nama Meja Diperbarui',
            'zone' => config('library.zones')[0],
            'capacity' => 2,
        ]);

        $this->assertSame($originalToken, $desk->fresh()->qr_token);
    }

    public function test_qr_token_remains_unchanged_when_desk_is_deactivated_and_reactivated(): void
    {
        $admin = $this->makeUser('admin', 'toggle');
        $desk = $this->makeDesk('QR-LIFE-TOGGLE');
        $originalToken = $desk->qr_token;

        $this->actingAs($admin)
            ->post(route('admin.desks.toggle', $desk))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($desk->fresh()->is_active);
        $this->assertSame($originalToken, $desk->fresh()->qr_token);

        $this->post(route('admin.desks.toggle', $desk->fresh()))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($desk->fresh()->is_active);
        $this->assertSame($originalToken, $desk->fresh()->qr_token);
    }

    public function test_soft_deleted_desk_qr_cannot_be_used_for_checkin(): void
    {
        $member = $this->makeUser('member', 'deleted');
        $desk = $this->makeDesk('QR-LIFE-DELETED');
        $token = $desk->qr_token;

        $desk->delete();

        $this->actingAs($member)
            ->get(route('checkin.show', $token))
            ->assertRedirect(route('scan'))
            ->assertSessionHas('qr_error');
    }

    public function test_member_cannot_open_single_desk_or_all_desk_qr_print_pages(): void
    {
        $member = $this->makeUser('member', 'forbidden');
        $desk = $this->makeDesk('QR-LIFE-FORBIDDEN');

        $this->actingAs($member)
            ->get(route('admin.desks.qr', $desk))
            ->assertForbidden();

        $this->get(route('admin.desks.qr-all'))
            ->assertForbidden();
    }

    public function test_admin_can_open_single_desk_and_all_desk_qr_print_pages(): void
    {
        $admin = $this->makeUser('admin', 'allowed');
        $desk = $this->makeDesk('QR-LIFE-ALLOWED');

        $this->actingAs($admin)
            ->get(route('admin.desks.qr', $desk))
            ->assertOk()
            ->assertViewIs('admin.desks.qr-sheet');

        $this->get(route('admin.desks.qr-all'))
            ->assertOk()
            ->assertViewIs('admin.desks.qr-sheet');
    }
}
