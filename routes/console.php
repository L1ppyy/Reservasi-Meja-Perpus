<?php

use Illuminate\Support\Facades\Schedule;

// Butuh cron: * * * * * php /path/ke/proyek/artisan schedule:run
// (Opsional: sistem juga menyinkronkan status secara otomatis setiap ada request.)
Schedule::command('bookings:sync')->everyMinute();
Schedule::command('notifications:booking-reminders')->everyMinute()->withoutOverlapping();
