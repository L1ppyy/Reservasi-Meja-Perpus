<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeskController as AdminDeskController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\DenahController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SettingsController;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\NoStoreQrPages;

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->isAdmin() ? 'admin.dashboard' : 'denah');
});

/* ---------- Tamu ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');

    // Masuk / daftar dengan Google
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');

    // Lupa password
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Callback Google: dipakai tamu (masuk/daftar) maupun pengguna yang sedang masuk (menghubungkan akun)
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');

/* ---------- Pengunjung (dan admin boleh melihat denah) ---------- */
Route::middleware(['auth', EnsureAccountActive::class])->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/denah', [DenahController::class, 'index'])->name('denah');

    Route::get('/booking', [BookingController::class, 'index'])->name('bookings.index');       // riwayat
    Route::get('/booking/buat', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/booking', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/booking/{booking}/checkout', [BookingController::class, 'checkout'])->name('bookings.checkout');
    Route::post('/booking/{booking}/perpanjang', [BookingController::class, 'extend'])->name('bookings.extend');

    Route::get('/scan', [CheckinController::class, 'scan'])
    ->middleware(NoStoreQrPages::class)
    ->name('scan');

    Route::get('/checkin/{token}', [CheckinController::class, 'show'])
    ->middleware(['throttle:30,1', NoStoreQrPages::class])
    ->name('checkin.show');

    Route::post('/checkin/{token}', [CheckinController::class, 'store'])
    ->middleware(['throttle:5,1', NoStoreQrPages::class])
    ->name('checkin.store');

    // Pengaturan: profil, keamanan, notifikasi, bantuan (pengunjung & admin)
    Route::prefix('pengaturan')->name('settings.')->group(function () {
        Route::redirect('/', '/pengaturan/profil')->name('index');
        Route::get('/profil', [SettingsController::class, 'profile'])->name('profile');
        Route::put('/profil', [SettingsController::class, 'updateProfile'])->middleware('throttle:10,1')->name('profile.update');
        Route::get('/keamanan', [SettingsController::class, 'security'])->name('security');
        Route::put('/keamanan/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
        Route::post('/keamanan/keluar-perangkat-lain', [SettingsController::class, 'logoutOthers'])->middleware('throttle:6,1')->name('sessions.logout-others');
        Route::get('/keamanan/google/hubungkan', [GoogleAuthController::class, 'link'])->middleware('throttle:10,1')->name('google.link');
        Route::post('/keamanan/google/putuskan', [SettingsController::class, 'googleUnlink'])->middleware('throttle:10,1')->name('google.unlink');
        Route::get('/notifikasi', [SettingsController::class, 'notifications'])->name('notifications');
        Route::get('/bantuan', [SettingsController::class, 'help'])->name('help');
    });

    Route::prefix('api')->group(function () {
        Route::get('/desks/status', [ApiController::class, 'deskStatus']);
        Route::get('/desks/{desk}/slots', [ApiController::class, 'slots']);
        Route::get('/my-active', [ApiController::class, 'myActive']);
    });
});

/* ---------- Admin ---------- */
Route::middleware(['auth', EnsureAccountActive::class, EnsureAdmin::class])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/monitoring/data', [MonitoringController::class, 'data'])->name('monitoring.data');

        Route::get('/meja', [AdminDeskController::class, 'index'])->name('desks.index');
        Route::get('/meja/tambah', [AdminDeskController::class, 'create'])->name('desks.create');
        Route::post('/meja', [AdminDeskController::class, 'store'])->name('desks.store');
        Route::get('/meja/qr-semua', [AdminDeskController::class, 'qrAll'])->name('desks.qr-all');
        Route::get('/meja/{desk}/edit', [AdminDeskController::class, 'edit'])->name('desks.edit');
        Route::put('/meja/{desk}', [AdminDeskController::class, 'update'])->name('desks.update');
        Route::get('/meja/{desk}/qr', [AdminDeskController::class, 'qr'])->name('desks.qr');
        Route::post('/meja/{desk}/toggle', [AdminDeskController::class, 'toggle'])->name('desks.toggle');
        Route::delete('/meja/{desk}', [AdminDeskController::class, 'destroy'])->name('desks.destroy');

        Route::get('/booking', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::post('/booking/{booking}/batal', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::post('/pengguna/{user}/pulihkan', [UserController::class, 'unblock'])->name('users.unblock');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
    });
