<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
            'g-recaptcha-response' => 'required|captcha',
        ]);

        // Login bisa dengan email ATAU ID anggota
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'member_id';

        if (Auth::attempt([$field => $data['login'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(Auth::user()->isAdmin() ? route('admin.dashboard') : route('denah'));
        }

        return back()->withErrors(['login' => 'Email/ID anggota atau password salah, atau akun dinonaktifkan.'])
            ->onlyInput('login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:100',
            'email'     => 'required|email|max:150|unique:users,email',
            'member_id' => 'nullable|string|max:30|unique:users,member_id',
            'password'  => 'required|string|min:8|confirmed',
            'g-recaptcha-response' => 'required|captcha',
        ]);

        $user = User::create($data + ['role' => 'member', 'is_active' => true]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('denah')->with('success', 'Registrasi berhasil. Selamat datang, ' . $user->name . '!');
    }

    /* ------------------------------------------------------------------
     |  Lupa password
     | ------------------------------------------------------------------ */

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    /** Kirim email berisi tautan reset password. */
    public function sendResetLink(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'g-recaptcha-response' => 'required|captcha',
        ], [
            'email.required' => 'Masukkan email akun Anda.',
        ]);

        $status = Password::sendResetLink($request->only('email'));

        // Pesan yang sama baik email terdaftar maupun tidak, supaya orang luar tidak bisa
        // menebak-nebak email mana saja yang punya akun di sistem ini.
        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Jika email tersebut terdaftar, tautan reset password sudah dikirim. Silakan cek kotak masuk (dan folder spam) Anda.');
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Anda baru saja meminta reset password. Coba lagi sebentar lagi.'])->onlyInput('email');
        }

        // Status lain (mis. email tidak terdaftar) -> tampilkan pesan yang sama seperti sukses,
        // supaya tidak membocorkan email mana yang terdaftar.
        return back()->with('success', 'Jika email tersebut terdaftar, tautan reset password sudah dikirim. Silakan cek kotak masuk (dan folder spam) Anda.');
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /** Proses submit password baru. */
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru Anda.');
        }

        $messages = [
            Password::INVALID_TOKEN => 'Tautan reset password sudah tidak berlaku atau kedaluwarsa. Silakan minta tautan baru.',
            Password::INVALID_USER  => 'Email tidak ditemukan.',
        ];

        return back()->withErrors(['email' => $messages[$status] ?? 'Gagal mengubah password. Silakan coba lagi.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
