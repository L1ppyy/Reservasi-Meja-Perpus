<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DeskCheckinToggleConcurrencyMySqlTest extends TestCase
{
    use DatabaseMigrations;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_checkin_and_admin_deactivation_are_serialized_without_inconsistent_state(): void
    {
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName(),
            'Tes konkurensi ini harus dijalankan dengan koneksi MySQL, bukan SQLite.'
        );

        $now = '2026-10-28 09:00:00';
        Carbon::setTestNow(Carbon::parse($now));

        $member = $this->makeUser('member', 'checkin-toggle-member@example.test');
        $admin = $this->makeUser('admin', 'checkin-toggle-admin@example.test');
        $desk = Desk::create([
            'code' => 'RACE-01',
            'name' => 'Meja Race Test',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);
        $booking = Booking::create([
            'user_id' => $member->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse('2026-10-28 09:00:00'),
            'end_at' => Carbon::parse('2026-10-28 10:00:00'),
            'purpose' => 'membaca',
            'status' => Booking::BOOKED,
        ]);

        $worker = base_path('tests/Support/desk_checkin_toggle_worker.php');
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'desk-checkin-toggle-' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);

        $startFile = $directory . DIRECTORY_SEPARATOR . 'start';
        $readyCheckin = $directory . DIRECTORY_SEPARATOR . 'ready-checkin';
        $readyToggle = $directory . DIRECTORY_SEPARATOR . 'ready-toggle';

        $common = [$now, $startFile];
        $checkin = new Process(array_merge(
            [PHP_BINARY, $worker, 'checkin'],
            $common,
            [$readyCheckin, (string) $member->id, (string) $desk->id, (string) $admin->id, (string) $booking->id]
        ), base_path());
        $toggle = new Process(array_merge(
            [PHP_BINARY, $worker, 'toggle'],
            $common,
            [$readyToggle, (string) $member->id, (string) $desk->id, (string) $admin->id, (string) $booking->id]
        ), base_path());

        try {
            $checkin->setTimeout(30);
            $toggle->setTimeout(30);
            $checkin->start();
            $toggle->start();

            $deadline = microtime(true) + 15;
            while ((!file_exists($readyCheckin) || !file_exists($readyToggle)) && microtime(true) < $deadline) {
                usleep(10_000);
            }

            $this->assertFileExists($readyCheckin, 'Worker check-in tidak siap tepat waktu.');
            $this->assertFileExists($readyToggle, 'Worker toggle tidak siap tepat waktu.');

            // Lepaskan check-in dan toggle admin pada waktu yang hampir bersamaan.
            file_put_contents($startFile, 'go');
            $checkin->wait();
            $toggle->wait();

            $this->assertTrue($checkin->isSuccessful(), "Worker check-in gagal: {$checkin->getErrorOutput()} {$checkin->getOutput()}");
            $this->assertTrue($toggle->isSuccessful(), "Worker toggle gagal: {$toggle->getErrorOutput()} {$toggle->getOutput()}");

            $checkinResult = json_decode(trim($checkin->getOutput()), true);
            $toggleResult = json_decode(trim($toggle->getOutput()), true);
            $this->assertIsArray($checkinResult, 'Output worker check-in bukan JSON yang valid.');
            $this->assertIsArray($toggleResult, 'Output worker toggle bukan JSON yang valid.');

            $freshDesk = $desk->fresh();
            $freshBooking = $booking->fresh();

            $checkinWon = $freshDesk->is_active
                && $freshBooking->status === Booking::ACTIVE
                && ($checkinResult['result'] ?? null) === 'success';
            $adminWon = !$freshDesk->is_active
                && $freshBooking->status === Booking::CANCELLED
                && ($checkinResult['result'] ?? null) === 'rejected';

            $this->assertTrue(
                $checkinWon || $adminWon,
                'Hasil akhir tidak konsisten. Desk active=' . (int) $freshDesk->is_active
                . ', booking status=' . $freshBooking->status
                . ', check-in=' . json_encode($checkinResult)
                . ', toggle=' . json_encode($toggleResult)
            );
        } finally {
            if ($checkin->isRunning()) {
                $checkin->stop(1);
            }
            if ($toggle->isRunning()) {
                $toggle->stop(1);
            }
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Concurrency Test',
            'email' => $email,
            'password' => 'test-password',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
