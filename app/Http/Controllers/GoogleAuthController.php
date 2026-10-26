<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Masuk / daftar dengan akun Google (OAuth lewat Laravel Socialite).
 *
 * Aturan keamanan:
 *  - Hanya email yang sudah diverifikasi Google yang diterima.
 *  - Akun password yang sudah ada TIDAK digabung otomatis lewat kesamaan email, karena aplikasi ini
 *    tidak memverifikasi email saat daftar (orang lain bisa saja sudah mendaftarkan email tersebut).
 *    Pengguna harus masuk dengan password dulu, lalu menghubungkan Google di Pengaturan > Keamanan.
 *  - Akun baru dari Google selalu berperan "member" dan harus aktif (is_active) seperti akun biasa.
 */
class GoogleAuthController extends Controller
{
    /** Mulai masuk / daftar dengan Google (dari halaman masuk atau daftar). */
    public function redirect(Request $request)
    {
        if (!$this->configured()) {
            return redirect()->route('login')->withErrors(['login' => 'Masuk dengan Google belum diaktifkan.']);
        }

        $request->session()->put('google_mode', 'login');

        return $this->toGoogle();
    }

    /** Mulai menghubungkan akun Google ke akun yang sedang masuk (Pengaturan > Keamanan). */
    public function link(Request $request)
    {
        if (!$this->configured()) {
            return redirect()->route('settings.security')->withErrors(['google' => 'Masuk dengan Google belum diaktifkan.']);
        }

        $request->session()->put('google_mode', 'link');

        return $this->toGoogle();
    }

    /** Google mengembalikan pengguna ke sini (satu alamat callback untuk masuk dan menghubungkan). */
    public function callback(Request $request)
    {
        $mode = $request->session()->pull('google_mode', 'login');

        if ($request->filled('error')) {   // pengguna menekan "Batal" di layar Google
            return $this->fail($mode, 'Proses dengan Google dibatalkan.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);

            return $this->fail($mode, 'Tidak dapat menyelesaikan proses dengan Google. Silakan coba lagi.');
        }

        $googleId = (string) $google->getId();
        $email    = mb_strtolower(trim((string) $google->getEmail()));
        $verified = filter_var($google->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($googleId === '' || $email === '' || !$verified) {
            return $this->fail($mode, 'Email akun Google tersebut belum terverifikasi, sehingga tidak bisa dipakai.');
        }

        return $mode === 'link'
            ? $this->handleLink($request, $googleId)
            : $this->handleLogin($request, $googleId, $email, trim((string) $google->getName()));
    }

    /* ------------------------------------------------------------------ */

    private function handleLogin(Request $request, string $googleId, string $email, string $name)
    {
        $user = User::where('google_id', $googleId)->first();

        if (!$user) {
            if (User::where('email', $email)->exists()) {
                // Jangan digabung otomatis (lihat catatan di atas kelas).
                return redirect()->route('login')
                    ->withErrors(['login' => 'Email ' . $email . ' sudah terdaftar dengan password. Masuk dengan password terlebih dahulu, lalu hubungkan akun Google di Pengaturan › Keamanan.'])
                    ->withInput(['login' => $email]);
            }

            $user = $this->createFromGoogle($googleId, $email, $name);
        }

        if (!$user->is_active) {
            return redirect()->route('login')
                ->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi petugas perpustakaan.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('denah'));
    }

    private function handleLink(Request $request, string $googleId)
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $owner = User::where('google_id', $googleId)->first();
        if ($owner && $owner->id !== $user->id) {
            return redirect()->route('settings.security')
                ->withErrors(['google' => 'Akun Google ini sudah terhubung dengan akun lain.']);
        }

        $user->forceFill(['google_id' => $googleId])->save();

        return redirect()->route('settings.security')
            ->with('success', 'Akun Google berhasil dihubungkan. Mulai sekarang Anda bisa masuk dengan tombol Google.');
    }

    private function createFromGoogle(string $googleId, string $email, string $name): User
    {
        $user = new User();
        $user->forceFill([
            'name'              => Str::limit($name !== '' ? $name : Str::before($email, '@'), 100, ''),
            'email'             => $email,
            'google_id'         => $googleId,
            'password'          => Str::random(48),   // tidak diketahui siapa pun; pengguna bisa membuat password sendiri di Pengaturan
            'has_password'      => false,
            'role'              => 'member',
            'is_active'         => true,
            'email_verified_at' => now(),
        ]);

        try {
            $user->save();
        } catch (QueryException $e) {
            // Dua callback hampir bersamaan untuk Google yang sama: pakai akun yang sudah terbuat.
            $existing = User::where('google_id', $googleId)->first();
            if (!$existing) {
                throw $e;
            }

            return $existing;
        }

        return $user;
    }

    private function fail(string $mode, string $message)
    {
        return $mode === 'link'
            ? redirect()->route('settings.security')->withErrors(['google' => $message])
            : redirect()->route('login')->withErrors(['login' => $message]);
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /** prompt=select_account: selalu tampilkan pilihan akun (penting di komputer perpustakaan yang dipakai bergantian). */
    private function toGoogle()
    {
        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }
}
