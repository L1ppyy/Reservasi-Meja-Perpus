<?php

use App\Models\Booking;
use App\Models\User;
use App\Services\InAppNotificationService;
use Illuminate\Contracts\Console\Kernel;

$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($argc !== 6) {
    fwrite(STDERR, "Argumen worker tidak lengkap.\n");
    exit(2);
}

[, $userId, $event, $bookingId, $startFile, $readyFile] = $argv;

// Beri tahu parent bahwa worker sudah siap.
file_put_contents($readyFile, 'ready');

$deadline = microtime(true) + 15;

while (! file_exists($startFile) && microtime(true) < $deadline) {
    usleep(5_000);
}

if (! file_exists($startFile)) {
    fwrite(STDERR, "Timeout menunggu sinyal mulai.\n");
    exit(3);
}

try {
    $user = User::findOrFail((int) $userId);
    $booking = Booking::findOrFail((int) $bookingId);

    app(InAppNotificationService::class)->sendOnce(
        $user,
        $event,
        'Pengingat pengujian',
        'Ini adalah notifikasi pengujian konkurensi.',
        $booking,
    );

    echo json_encode([
        'result' => 'completed',
        'user_id' => $user->id,
        'booking_id' => $booking->id,
        'event' => $event,
    ], JSON_UNESCAPED_SLASHES).PHP_EOL;

    exit(0);
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        get_class($exception).': '.$exception->getMessage().PHP_EOL,
    );

    exit(1);
}
