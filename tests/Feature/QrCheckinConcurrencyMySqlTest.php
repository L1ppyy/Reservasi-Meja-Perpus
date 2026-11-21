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

class QrCheckinConcurrencyMySqlTest extends TestCase
{
    use DatabaseMigrations;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_two_simultaneous_qr_checkins_only_activate_the_booking_once(): void
    {
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName(),
            'Tes konkurensi QR harus dijalankan dengan koneksi MySQL, bukan SQLite.'
        );

        $now = '2026-11-18 10:00:00';
        Carbon::setTestNow(Carbon::parse($now, 'Asia/Jakarta'));

        $member = User::create([
            'name' => 'QR Concurrency Member',
            'email' => 'qr-concurrency-member@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'QR Concurrency Admin',
            'email' => 'qr-concurrency-admin@example.test',
            'password' => 'test-password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $desk = Desk::create([
            'code' => 'QR-RACE-01',
            'name' => 'Meja QR Race Test',
            'zone' => 'Ruang Baca',
            'capacity' => 1,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'user_id' => $member->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse($now, 'Asia/Jakarta'),
            'end_at' => Carbon::parse($now, 'Asia/Jakarta')->addHours(2),
            'purpose' => 'membaca',
            'status' => Booking::BOOKED,
        ]);

        // Gunakan worker MySQL yang sama dengan tes konkurensi check-in vs toggle.
        $worker = base_path('tests/Support/desk_checkin_toggle_worker.php');
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qr-checkin-race-' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);

        $startFile = $directory . DIRECTORY_SEPARATOR . 'start';
        $readyOne = $directory . DIRECTORY_SEPARATOR . 'ready-one';
        $readyTwo = $directory . DIRECTORY_SEPARATOR . 'ready-two';

        $common = [$now, $startFile];
        $first = new Process(array_merge(
            [PHP_BINARY, $worker, 'checkin'],
            $common,
            [$readyOne, (string) $member->id, (string) $desk->id, (string) $admin->id, (string) $booking->id]
        ), base_path());
        $second = new Process(array_merge(
            [PHP_BINARY, $worker, 'checkin'],
            $common,
            [$readyTwo, (string) $member->id, (string) $desk->id, (string) $admin->id, (string) $booking->id]
        ), base_path());

        try {
            $first->setTimeout(30);
            $second->setTimeout(30);
            $first->start();
            $second->start();

            $deadline = microtime(true) + 15;
            while ((!file_exists($readyOne) || !file_exists($readyTwo)) && microtime(true) < $deadline) {
                usleep(10_000);
            }

            $this->assertFileExists($readyOne, 'Worker QR pertama tidak siap tepat waktu.');
            $this->assertFileExists($readyTwo, 'Worker QR kedua tidak siap tepat waktu.');

            // Lepaskan kedua request QR hampir bersamaan.
            file_put_contents($startFile, 'go');
            $first->wait();
            $second->wait();

            $this->assertTrue($first->isSuccessful(), "Worker QR pertama gagal: {$first->getErrorOutput()} {$first->getOutput()}");
            $this->assertTrue($second->isSuccessful(), "Worker QR kedua gagal: {$second->getErrorOutput()} {$second->getOutput()}");

            $firstResult = json_decode(trim($first->getOutput()), true);
            $secondResult = json_decode(trim($second->getOutput()), true);
            $this->assertIsArray($firstResult, 'Output worker QR pertama bukan JSON valid.');
            $this->assertIsArray($secondResult, 'Output worker QR kedua bukan JSON valid.');

            $results = [
                $firstResult['result'] ?? null,
                $secondResult['result'] ?? null,
            ];
            sort($results);

            $this->assertSame(
                ['rejected', 'success'],
                $results,
                'Harus tepat satu check-in berhasil dan satu ditolak. Hasil: '
                . json_encode([$firstResult, $secondResult], JSON_UNESCAPED_SLASHES)
            );

            $freshBooking = $booking->fresh();
            $this->assertSame(Booking::ACTIVE, $freshBooking->status);
            $this->assertNotNull($freshBooking->checked_in_at);
            $this->assertSame(1, Booking::where('user_id', $member->id)->where('status', Booking::ACTIVE)->count());
        } finally {
            if ($first->isRunning()) {
                $first->stop(1);
            }
            if ($second->isRunning()) {
                $second->stop(1);
            }
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }
}
