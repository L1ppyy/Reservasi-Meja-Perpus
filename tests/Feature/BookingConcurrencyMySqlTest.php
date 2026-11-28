<?php

namespace Tests\Feature;

use App\Models\Desk;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class BookingConcurrencyMySqlTest extends TestCase
{
    use DatabaseMigrations;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_only_one_of_two_simultaneous_overlapping_bookings_for_same_desk_succeeds(): void
    {
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName(),
            'Tes konkurensi ini harus dijalankan dengan koneksi MySQL, bukan SQLite.'
        );

        Carbon::setTestNow(Carbon::parse('2026-10-28 07:00:00'));

        $user1 = $this->makeUser('concurrency-one@example.test');
        $user2 = $this->makeUser('concurrency-two@example.test');
        $desk = $this->makeDesk();

        $worker = base_path('tests/Support/booking_concurrency_worker.php');
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'booking-concurrency-' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);

        $startFile = $directory . DIRECTORY_SEPARATOR . 'start';
        $ready1 = $directory . DIRECTORY_SEPARATOR . 'ready-1';
        $ready2 = $directory . DIRECTORY_SEPARATOR . 'ready-2';

        $now = '2026-10-28 07:00:00';
        $start = '2026-10-28 09:00:00';
        $args = [$worker, $now, $start, '60', 'membaca', $startFile];

        $process1 = new Process(array_merge([PHP_BINARY], $args, [(string) $user1->id, (string) $desk->id, $ready1]), base_path());
        $process2 = new Process(array_merge([PHP_BINARY], $args, [(string) $user2->id, (string) $desk->id, $ready2]), base_path());

        try {
            $process1->setTimeout(30);
            $process2->setTimeout(30);
            $process1->start();
            $process2->start();

            $deadline = microtime(true) + 15;
            while ((!file_exists($ready1) || !file_exists($ready2)) && microtime(true) < $deadline) {
                usleep(10_000);
            }

            $this->assertFileExists($ready1, 'Worker pertama tidak siap tepat waktu.');
            $this->assertFileExists($ready2, 'Worker kedua tidak siap tepat waktu.');

            // Lepaskan kedua proses sedekat mungkin waktunya.
            file_put_contents($startFile, 'go');
            $process1->wait();
            $process2->wait();

            $this->assertTrue($process1->isSuccessful(), "Worker pertama gagal: {$process1->getErrorOutput()} {$process1->getOutput()}");
            $this->assertTrue($process2->isSuccessful(), "Worker kedua gagal: {$process2->getErrorOutput()} {$process2->getOutput()}");

            $result1 = json_decode(trim($process1->getOutput()), true);
            $result2 = json_decode(trim($process2->getOutput()), true);
            $this->assertIsArray($result1, 'Output worker pertama bukan JSON yang valid.');
            $this->assertIsArray($result2, 'Output worker kedua bukan JSON yang valid.');

            $successCount = (int) (($result1['result'] ?? null) === 'success')
                + (int) (($result2['result'] ?? null) === 'success');
            $rejectedCount = (int) (($result1['result'] ?? null) === 'rejected')
                + (int) (($result2['result'] ?? null) === 'rejected');

            $this->assertSame(1, $successCount, 'Harus tepat satu booking yang berhasil. Worker: ' . json_encode([$result1, $result2]));
            $this->assertSame(1, $rejectedCount, 'Satu booking lainnya harus ditolak. Worker: ' . json_encode([$result1, $result2]));
            $this->assertSame(1, DB::table('bookings')->where('desk_id', $desk->id)->count(), 'Database seharusnya hanya menyimpan satu booking pada skenario ini.');
        } finally {
            if ($process1->isRunning()) {
                $process1->stop(1);
            }
            if ($process2->isRunning()) {
                $process2->stop(1);
            }
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }

	
    public function test_only_one_of_two_simultaneous_overlapping_bookings_for_same_user_on_different_desks_succeeds(): void
    {
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName(),
            'Tes konkurensi ini harus dijalankan dengan koneksi MySQL, bukan SQLite.'
        );

        $now = '2026-10-28 07:00:00';
        Carbon::setTestNow(Carbon::parse($now));

        $user = $this->makeUser('same-user-concurrency@example.test');
        $desk1 = $this->makeDesk();
        $desk2 = Desk::create([
            'code' => 'CONC-02',
            'name' => 'Concurrency Test Desk 2',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);

        $worker = base_path('tests/Support/booking_concurrency_worker.php');
        $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'booking-same-user-race-' . bin2hex(random_bytes(6));
        mkdir($directory, 0777, true);

        $startFile = $directory . DIRECTORY_SEPARATOR . 'start';
        $ready1 = $directory . DIRECTORY_SEPARATOR . 'ready-1';
        $ready2 = $directory . DIRECTORY_SEPARATOR . 'ready-2';

        $start = '2026-10-28 09:00:00';
        $args = [$worker, $now, $start, '60', 'membaca', $startFile];

        $process1 = new Process(
            array_merge([PHP_BINARY], $args, [(string) $user->id, (string) $desk1->id, $ready1]),
            base_path()
        );
        $process2 = new Process(
            array_merge([PHP_BINARY], $args, [(string) $user->id, (string) $desk2->id, $ready2]),
            base_path()
        );

        try {
            $process1->setTimeout(30);
            $process2->setTimeout(30);
            $process1->start();
            $process2->start();

            $deadline = microtime(true) + 15;
            while ((!file_exists($ready1) || !file_exists($ready2)) && microtime(true) < $deadline) {
                usleep(10_000);
            }

            $this->assertFileExists($ready1, 'Worker pertama tidak siap tepat waktu.');
            $this->assertFileExists($ready2, 'Worker kedua tidak siap tepat waktu.');

            file_put_contents($startFile, 'go');
            $process1->wait();
            $process2->wait();

            $this->assertTrue(
                $process1->isSuccessful(),
                "Worker pertama gagal: {$process1->getErrorOutput()} {$process1->getOutput()}"
            );
            $this->assertTrue(
                $process2->isSuccessful(),
                "Worker kedua gagal: {$process2->getErrorOutput()} {$process2->getOutput()}"
            );

            $result1 = json_decode(trim($process1->getOutput()), true);
            $result2 = json_decode(trim($process2->getOutput()), true);

            $this->assertIsArray($result1, 'Output worker pertama bukan JSON valid.');
            $this->assertIsArray($result2, 'Output worker kedua bukan JSON valid.');

            $results = [
                $result1['result'] ?? null,
                $result2['result'] ?? null,
            ];
            sort($results);

            $this->assertSame(
                ['rejected', 'success'],
                $results,
                'Harus tepat satu booking berhasil dan satu ditolak. Worker: '
                . json_encode([$result1, $result2], JSON_UNESCAPED_SLASHES)
            );

            $this->assertSame(
                1,
                DB::table('bookings')->where('user_id', $user->id)->count(),
                'Pengguna seharusnya hanya memiliki satu booking yang berhasil tersimpan.'
            );

            $this->assertSame(
                1,
                DB::table('bookings')
                    ->where('user_id', $user->id)
                    ->whereIn('desk_id', [$desk1->id, $desk2->id])
                    ->count()
            );
        } finally {
            if ($process1->isRunning()) {
                $process1->stop(1);
            }
            if ($process2->isRunning()) {
                $process2->stop(1);
            }
            foreach (glob($directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($directory);
        }
    }


    private function makeUser(string $email): User
    {
        return User::create([
            'name' => 'Concurrency Test User',
            'email' => $email,
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);
    }

    private function makeDesk(): Desk
    {
        return Desk::create([
            'code' => 'CONC-01',
            'name' => 'Concurrency Test Desk',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);
    }
}
