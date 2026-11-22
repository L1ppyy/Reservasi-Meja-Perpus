<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_total_minutes_includes_active_sessions_consistently_with_top_desks(): void
    {
        $admin = $this->makeUser('admin', 'report-admin@example.test');
        $member = $this->makeUser('member', 'report-member@example.test');
        $desk = $this->makeDesk();

        Booking::create([
            'user_id' => $member->id,
            'desk_id' => $desk->id,
            'start_at' => now()->subMinutes(20),
            'end_at' => now()->addHour(),
            'purpose' => 'membaca',
            'status' => Booking::ACTIVE,
            'checked_in_at' => now()->subMinutes(30),
            'checked_out_at' => null,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]));

        $response->assertOk();

        $usedMinutes = (int) $response->viewData('usedMinutes');
        $this->assertGreaterThanOrEqual(29, $usedMinutes);
        $this->assertLessThanOrEqual(31, $usedMinutes);

        $topDesks = $response->viewData('topDesks');
        $this->assertTrue($topDesks->contains(function ($row) use ($desk) {
            return $row->code === $desk->code
                && (int) $row->minutes >= 29
                && (int) $row->minutes <= 31;
        }));
    }

    public function test_csv_export_neutralizes_spreadsheet_formula_values(): void
    {
        $admin = $this->makeUser('admin', 'csv-admin@example.test');
        $member = $this->makeUser('member', 'csv-member@example.test');
        $member->name = '=HYPERLINK("https://example.test","click")';
        $member->email = '+SUM(1,1)@example.test';
        $member->save();

        $desk = $this->makeDesk();

        Booking::create([
            'user_id' => $member->id,
            'desk_id' => $desk->id,
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'purpose' => 'lainnya',
            'purpose_detail' => '@SUM(1,1)',
            'status' => Booking::BOOKED,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+SUM(1,1)", $csv);
        $this->assertStringContainsString("'@SUM(1,1)", $csv);
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Report Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'REPORT-01',
            'name' => 'Meja Report Test',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }
}
