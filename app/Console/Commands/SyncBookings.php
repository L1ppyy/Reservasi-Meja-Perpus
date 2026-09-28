<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class SyncBookings extends Command
{
    protected $signature = 'bookings:sync';

    protected $description = 'Tandai booking tidak hadir & selesaikan sesi yang waktunya habis';

    public function handle(BookingService $service): int
    {
        $service->sync();
        $this->info('Status booking disinkronkan.');

        return self::SUCCESS;
    }
}
