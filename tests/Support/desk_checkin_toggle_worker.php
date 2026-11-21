<?php

use App\Exceptions\BookingException;
use App\Http\Controllers\Admin\DeskController;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($argc !== 9) {
    fwrite(STDERR, "Argumen worker tidak lengkap.\n");
    exit(2);
}

[, $operation, $frozenNow, $startFile, $readyFile, $userId, $deskId, $adminId, $bookingId] = $argv;
Carbon::setTestNow(Carbon::parse($frozenNow));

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
    $desk = Desk::findOrFail((int) $deskId);
    $service = app(BookingService::class);

    if ($operation === 'checkin') {
        $user = User::findOrFail((int) $userId);
        $booking = $service->checkIn($user, $desk);
        echo json_encode(['result' => 'success', 'booking_id' => $booking->id], JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    }

    if ($operation === 'toggle' || $operation === 'destroy') {
        User::findOrFail((int) $adminId);
        // Panggil method controller yang sama dengan route admin.
        // Referer dibutuhkan agar redirect()->back() bekerja saat worker via CLI.
        $action = $operation === 'destroy' ? 'destroy' : 'toggle';
        $method = $operation === 'destroy' ? 'DELETE' : 'POST';
        $request = Request::create('/admin/desks/' . $deskId, $method, [], [], [], [
            'HTTP_REFERER' => '/admin/desks',
        ]);
        $app->instance('request', $request);
        $controller = app(DeskController::class);
        $response = $operation === 'destroy'
            ? $controller->destroy($desk, $service)
            : $controller->toggle($desk, $service);

        echo json_encode([
            'result' => 'success',
            'action' => $action,
            'status' => method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null,
        ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    }

    throw new RuntimeException('Operasi worker tidak dikenal.');
} catch (BookingException $exception) {
    echo json_encode(['result' => 'rejected', 'message' => $exception->getMessage()], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (\\Illuminate\\Database\\Eloquent\\ModelNotFoundException $exception) {
    echo json_encode(['result' => 'rejected', 'message' => 'Meja tidak lagi tersedia.'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
