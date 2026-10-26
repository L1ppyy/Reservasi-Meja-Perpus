@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<h1>Selamat datang kembali</h1>
<p class="lead">Masuk untuk melihat denah meja dan membuat booking.</p>

@include('auth._google', ['label' => 'Masuk dengan Google', 'divider' => 'atau masuk dengan email'])

<form method="POST" action="{{ route('login') }}">
    @csrf
    <label for="login">Email atau ID anggota</label>
    <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus placeholder="nama@email.com atau AGT0001">

    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="••••••••">

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.9rem">
        <label class="check" style="margin:0"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <a href="{{ route('password.request') }}" style="font-size:.86rem">Lupa password?</a>
    </div>

    <!-- Widget reCAPTCHA -->
    <div class="mb-3">
        {!! NoCaptcha::display() !!}
        @if ($errors->has('g-recaptcha-response'))
            <span class="text-danger small">
                <strong>{{ $errors->first('g-recaptcha-response') }}</strong>
            </span>
        @endif
    </div>

    <!-- Skrip JavaScript reCAPTCHA (Bisa ditaruh langsung di sini tanpa perlu di head/body) -->
    {!! NoCaptcha::renderJs() !!}

    <button class="btn block" style="margin-top:1.3rem">Masuk</button>
</form>


<p class="fp-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
