<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use App\Notifications\BookingInAppNotification;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class InAppNotificationConcurrencyMySqlTest extends TestCase
{
    use DatabaseMigrations;

    public function test_simultaneous_identical_notifications_are_sent_only_once(): void
    {
        $this->assertSame(
            'mysql',
            DB::connection()->getDriverName(),
            'Tes konkurensi ini harus dijalankan dengan MySQL, bukan SQLite.',
        );

        $user = User::create([
            'name' => 'Notification Concurrency User',
            'email' => 'notification-concurrency@example.test',
            'password' => 'test-password',
            'role' => 'member',
            'is_active' => true,
        ]);

        $desk = Desk::create([
            'code' => 'NOTIF-CONC-01',
            'name' => 'Notification Concurrency Desk',
            'zone' => 'Ruang Referensi',
            'capacity' => 1,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'user_id' => $user->id,
            'desk_id' => $desk->id,
            'start_at' => now()->addHour(),
            'end_at' => now()->addHours(2),
            'status' => Booking::BOOKED,
        ]);

        $worker = base_path('tests/Support/notification_concurrency_worker.php');

        $directory = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR
            .'notification-concurrency-'
            .bin2hex(random_bytes(6));

        mkdir($directory, 0777, true);

        $startFile = $directory.DIRECTORY_SEPARATOR.'start';
        $ready1 = $directory.DIRECTORY_SEPARATOR.'ready-1';
        $ready2 = $directory.DIRECTORY_SEPARATOR.'ready-2';

        $args = [
            $worker,
            (string) $user->id,
            'booking_start_reminder_15',
            (string) $booking->id,
            $startFile,
        ];

        $process1 = new Process(
            array_merge([PHP_BINARY], $args, [$ready1]),
            base_path(),
        );

        $process2 = new Process(
            array_merge([PHP_BINARY], $args, [$ready2]),
            base_path(),
        );

        try {
            $process1->setTimeout(30);
            $process2->setTimeout(30);

            $process1->start();
            $process2->start();

            $deadline = microtime(true) + 15;

            while (
                (! file_exists($ready1) || ! file_exists($ready2))
                && microtime(true) < $deadline
            ) {
                usleep(10_000);
            }

            $this->assertFileExists($ready1, 'Worker pertama tidak siap tepat waktu.');
            $this->assertFileExists($ready2, 'Worker kedua tidak siap tepat waktu.');

            // Lepaskan kedua worker hampir bersamaan.
            file_put_contents($startFile, 'go');

            $process1->wait();
            $process2->wait();

            $this->assertTrue(
                $process1->isSuccessful(),
                "Worker pertama gagal: {$process1->getErrorOutput()} {$process1->getOutput()}",
            );

            $this->assertTrue(
                $process2->isSuccessful(),
                "Worker kedua gagal: {$process2->getErrorOutput()} {$process2->getOutput()}",
            );

            $result1 = json_decode(trim($process1->getOutput()), true);
            $result2 = json_decode(trim($process2->getOutput()), true);

            $this->assertIsArray($result1);
            $this->assertIsArray($result2);

            $this->assertSame('completed', $result1['result'] ?? null);
            $this->assertSame('completed', $result2['result'] ?? null);

            $notificationCount = DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $user->id)
                ->where('type', BookingInAppNotification::class)
                ->where('data->event', 'booking_start_reminder_15')
                ->where('data->booking_id', $booking->id)
                ->count();

            $this->assertSame(
                1,
                $notificationCount,
                'Dua proses bersamaan seharusnya hanya menghasilkan satu notifikasi.',
            );
        } finally {
            if ($process1->isRunning()) {
                $process1->stop(1);
            }

            if ($process2->isRunning()) {
                $process2->stop(1);
            }

            foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
                @unlink($file);
            }

            @rmdir($directory);
        }
    }
}
