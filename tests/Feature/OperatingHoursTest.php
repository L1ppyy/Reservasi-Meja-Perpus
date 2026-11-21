<?php

namespace Tests\Feature;

use App\Exceptions\BookingException;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Jam operasional per ruang:
 *  - Senin–Kamis: semua ruang 08:00–15:00
 *  - Jumat: tutup
 *  - Sabtu–Minggu: Saleh Danasmita 08:00–20:00, Lasminingrat 08:00–15:00, Referensi & Multimedia tutup
 *  - Hari libur nasional / cuti bersama (config/holidays.php): semua ruang tutup
 */
class OperatingHoursTest extends TestCase
{
    use RefreshDatabase;

    private const LASMI      = 'Ruang Baca R.A. Lasminingrat';
    private const SALEH      = 'Ruang Baca Saleh Danasmita';
    private const REFERENSI  = 'Ruang Referensi';
    private const MULTIMEDIA = 'Ruang Multimedia';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-18 07:00:00'));   // Rabu
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /* ---------------- jam per ruang ---------------- */

    public function test_monday_to_thursday_all_zones_open_0800_to_1500(): void
    {
        $svc = app(BookingService::class);

        foreach ([self::LASMI, self::SALEH, self::REFERENSI, self::MULTIMEDIA] as $zone) {
            foreach (['2026-11-16', '2026-11-17', '2026-11-18', '2026-11-19'] as $date) {   // Senin–Kamis
                $this->assertSame(
                    ['open' => '08:00', 'close' => '15:00'],
                    $svc->getOperatingHours(Carbon::parse($date), $zone),
                    "$zone pada $date"
                );
            }
        }
    }

    public function test_friday_is_closed_for_every_zone(): void
    {
        $svc = app(BookingService::class);

        foreach ([self::LASMI, self::SALEH, self::REFERENSI, self::MULTIMEDIA] as $zone) {
            $this->assertNull($svc->getOperatingHours(Carbon::parse('2026-11-20'), $zone));   // Jumat
        }
        $this->assertSame('Perpustakaan tutup setiap hari Jumat.', $svc->closureReason(Carbon::parse('2026-11-20'), self::SALEH));
    }

    public function test_weekend_hours_differ_per_zone(): void
    {
        $svc = app(BookingService::class);
        $sat = Carbon::parse('2026-11-21');   // Sabtu
        $sun = Carbon::parse('2026-11-22');   // Minggu

        foreach ([$sat, $sun] as $day) {
            $this->assertSame(['open' => '08:00', 'close' => '20:00'], $svc->getOperatingHours($day, self::SALEH));
            $this->assertSame(['open' => '08:00', 'close' => '15:00'], $svc->getOperatingHours($day, self::LASMI));
            $this->assertNull($svc->getOperatingHours($day, self::REFERENSI));
            $this->assertNull($svc->getOperatingHours($day, self::MULTIMEDIA));
        }

        $this->assertSame('Ruang Referensi tutup pada hari Sabtu dan Minggu.', $svc->closureReason($sat, self::REFERENSI));
        $this->assertNull($svc->closureReason($sat, self::SALEH));
    }

    public function test_library_wide_hours_use_the_widest_range(): void
    {
        $svc = app(BookingService::class);

        $this->assertSame(['open' => '08:00', 'close' => '20:00'], $svc->getOperatingHours(Carbon::parse('2026-11-21')));   // Sabtu
        $this->assertSame(['open' => '08:00', 'close' => '15:00'], $svc->getOperatingHours(Carbon::parse('2026-11-18')));   // Rabu
        $this->assertNull($svc->getOperatingHours(Carbon::parse('2026-11-20')));                                              // Jumat
        $this->assertSame(8, $svc->earliestOpenHour());
        $this->assertSame(20, $svc->latestCloseHour());
    }

    /* ---------------- hari libur / cuti bersama ---------------- */

    public function test_national_holiday_and_collective_leave_close_all_zones_even_on_weekend(): void
    {
        $svc = app(BookingService::class);

        // 24 Des 2026 (Kamis) = cuti bersama Natal; 25 Des 2027 (Sabtu) = Natal, Saleh biasanya buka di Sabtu.
        foreach (['2026-12-24', '2026-12-25', '2027-12-25', '2027-01-05'] as $date) {
            foreach ([self::LASMI, self::SALEH, self::REFERENSI, self::MULTIMEDIA] as $zone) {
                $this->assertNull($svc->getOperatingHours(Carbon::parse($date), $zone), "$zone pada $date");
            }
        }
        $this->assertStringContainsString('Natal', $svc->closureReason(Carbon::parse('2027-12-25'), self::SALEH));
        $this->assertNull($svc->getOperatingHours(Carbon::parse('2027-12-25')));
    }

    public function test_every_holiday_entry_is_a_valid_date_with_a_label(): void
    {
        foreach (config('holidays') as $date => $label) {
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $date);
            $this->assertSame($date, Carbon::createFromFormat('Y-m-d', $date)->format('Y-m-d'), "Tanggal tidak valid: $date");
            $this->assertNotSame('', trim($label));
        }
    }

    /* ---------------- booking ---------------- */

    public function test_cannot_book_on_collective_leave_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 07:00:00'));   // Senin; 24 Des masih dalam 7 hari ke depan

        try {
            app(BookingService::class)->create($this->makeUser(), $this->makeDesk(self::SALEH), Carbon::parse('2026-12-24 09:00:00'), 60, 'membaca');
            $this->fail('Booking di hari cuti bersama seharusnya ditolak.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Cuti Bersama Kelahiran Yesus Kristus', $e->getMessage());
        }

        // Rabu 23 Des masih hari kerja biasa.
        $b = app(BookingService::class)->create($this->makeUser('b@example.test'), $this->makeDesk(self::SALEH), Carbon::parse('2026-12-23 09:00:00'), 60, 'membaca');
        $this->assertSame('2026-12-23 10:00:00', $b->end_at->format('Y-m-d H:i:s'));
    }

    public function test_reference_and_multimedia_rooms_cannot_be_booked_on_weekend(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 07:00:00'));   // Kamis

        foreach ([self::REFERENSI, self::MULTIMEDIA] as $i => $zone) {
            try {
                app(BookingService::class)->create($this->makeUser("w$i@example.test"), $this->makeDesk($zone), Carbon::parse('2026-11-21 09:00:00'), 60, 'membaca');
                $this->fail("$zone seharusnya tutup di hari Sabtu.");
            } catch (BookingException $e) {
                $this->assertSame("$zone tutup pada hari Sabtu dan Minggu.", $e->getMessage());
            }
        }
    }

    public function test_lasminingrat_weekend_booking_must_end_by_1500_while_saleh_may_run_to_2000(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 07:00:00'));   // Kamis
        $svc = app(BookingService::class);

        // Lasminingrat Sabtu: selesai tepat 15:00 boleh, lewat 15:00 ditolak.
        $ok = $svc->create($this->makeUser('l1@example.test'), $this->makeDesk(self::LASMI), Carbon::parse('2026-11-21 14:00:00'), 60, 'membaca');
        $this->assertSame('2026-11-21 15:00:00', $ok->end_at->format('Y-m-d H:i:s'));

        $this->expectException(BookingException::class);
        $this->expectExceptionMessage('sebelum ruangan tutup');
        $svc->create($this->makeUser('l2@example.test'), $this->makeDesk(self::LASMI), Carbon::parse('2026-11-21 14:30:00'), 60, 'membaca');
    }

    public function test_saleh_weekend_booking_can_end_at_2000(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-19 07:00:00'));   // Kamis

        $b = app(BookingService::class)->create($this->makeUser(), $this->makeDesk(self::SALEH), Carbon::parse('2026-11-22 18:00:00'), 120, 'membaca');   // Minggu
        $this->assertSame('2026-11-22 20:00:00', $b->end_at->format('Y-m-d H:i:s'));
    }

    /* ---------------- API slot ---------------- */

    public function test_slots_api_reports_zone_hours_and_closure_reason(): void
    {
        $user    = $this->makeUser();
        $saleh   = $this->makeDesk(self::SALEH);
        $referen = $this->makeDesk(self::REFERENSI);

        // Sabtu: Saleh buka sampai 20:00, slot terakhir untuk durasi 60 menit mulai 19:00
        $res = $this->actingAs($user)->getJson("/api/desks/{$saleh->id}/slots?date=2026-11-21&duration=60")->assertOk();
        $res->assertJsonPath('closed', false)->assertJsonPath('close', '20:00');
        $times = collect($res->json('slots'))->pluck('time');
        $this->assertTrue($times->contains('19:00'));

        // Sabtu: Referensi tutup, dengan alasan
        $this->actingAs($user)->getJson("/api/desks/{$referen->id}/slots?date=2026-11-21&duration=60")
            ->assertOk()
            ->assertJsonPath('closed', true)
            ->assertJsonPath('reason', 'Ruang Referensi tutup pada hari Sabtu dan Minggu.')
            ->assertJsonPath('slots', []);

        // Jumat tutup untuk semua ruang
        $this->actingAs($user)->getJson("/api/desks/{$saleh->id}/slots?date=2026-11-20&duration=60")
            ->assertOk()->assertJsonPath('closed', true);
    }

    public function test_schedule_lines_describe_the_rules(): void
    {
        $lines = app(BookingService::class)->scheduleLines();

        $this->assertSame('Senin–Kamis: semua ruang 08.00–15.00', $lines[0]);
        $this->assertSame('Jumat: tutup', $lines[1]);
        $this->assertStringContainsString('08.00–20.00: Ruang Baca Saleh Danasmita', $lines[2]);
        $this->assertStringContainsString('08.00–15.00: Ruang Baca R.A. Lasminingrat', $lines[2]);
        $this->assertStringContainsString('tutup: Ruang Referensi dan Ruang Multimedia', $lines[2]);
    }

    /* ---------------- helper ---------------- */

    private function makeUser(string $email = 'oh-test@example.test'): User
    {
        return User::create([
            'name' => 'Member Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(string $zone): Desk
    {
        static $n = 0;
        $n++;

        return Desk::create([
            'code' => sprintf('OH-%02d', $n),
            'name' => 'Meja OH ' . $n,
            'zone' => $zone,
            'capacity' => 1,
            'is_active' => true,
        ]);
    }
}
