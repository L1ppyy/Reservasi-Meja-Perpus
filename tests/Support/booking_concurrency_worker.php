<?php

use App\Exceptions\BookingException;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($argc !== 9) {
    fwrite(STDERR, "Argumen worker tidak lengkap.\n");
    exit(2);
}

[, $frozenNow, $startAt, $duration, $purpose, $startFile, $userId, $deskId, $readyFile] = $argv;
Carbon::setTestNow(Carbon::parse($frozenNow));

// Beri tahu parent bahwa proses sudah siap; parent melepas semua worker bersama-sama.
file_put_contents($readyFile, 'ready');
$deadline = microtime(true) + 15;
while (!file_exists($startFile) && microtime(true) < $deadline) {
    usleep(5_000);
}
if (!file_exists($startFile)) {
    fwrite(STDERR, "Timeout menunggu sinyal mulai.\n");
    exit(3);
}

try {
    $user = User::findOrFail((int) $userId);
    $desk = Desk::findOrFail((int) $deskId);
    $booking = app(BookingService::class)->create(
        $user,
        $desk,
        Carbon::parse($startAt),
        (int) $duration,
        $purpose,
    );

    echo json_encode(['result' => 'success', 'booking_id' => $booking->id], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (BookingException $exception) {
    echo json_encode(['result' => 'rejected', 'message' => $exception->getMessage()], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
