@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth-page">
    <div class="auth-shell">
        <div class="auth-brand">
            <div class="auth-logo-wrap">
                <img src="{{ asset('images/perpus-logo.png') }}" alt="Logo Reservasi Meja Perpustakaan Kota Bogor" class="auth-logo">
            </div>
            <div class="auth-brand-text">
                <h1>Reservasi Meja</h1>
                <p>Perpustakaan Kota Bogor</p>
            </div>
        </div>

        <div class="auth-card">
            <div class="auth-heading">
                <span class="auth-eyebrow">SELAMAT DATANG</span>
                <h2>Masuk ke akun Anda</h2>
                <p>Silakan masuk untuk melakukan reservasi meja perpustakaan.</p>
            </div>

            <form method="POST" action="{{ route('login') }}" class="auth-form">
                @csrf

                <div class="form-group">
                    <label for="login">Email atau ID anggota</label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true">@</span>
                        <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" placeholder="Masukkan email atau ID anggota" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true">●</span>
                        <input id="password" type="password" name="password" autocomplete="current-password" placeholder="Masukkan password" required>
                    </div>
                </div>

                <div class="auth-options">
                    <label class="check"><input type="checkbox" name="remember" value="1"> <span>Ingat saya</span></label>
                </div>

                <button class="btn auth-submit" type="submit">Masuk ke Sistem</button>
            </form>

            <div class="auth-divider"><span>atau</span></div>

            <p class="auth-register">Belum memiliki akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
        </div>

        <p class="auth-footer">Sistem Reservasi &amp; Monitoring Meja · Perpustakaan Kota Bogor</p>
    </div>
</div>
@endsection
