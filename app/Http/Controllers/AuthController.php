<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
