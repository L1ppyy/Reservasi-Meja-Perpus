@extends('layouts.guest')
@section('title', 'Registrasi')
@section('content')
<h1>Buat akun pengunjung</h1>
<p class="lead">Satu akun untuk memesan meja baca kapan saja.</p>

@include('auth._google', ['label' => 'Daftar dengan Google', 'divider' => 'atau daftar dengan email'])

<form method="POST" action="{{ route('register') }}">
    @csrf
    <label for="name">Nama lengkap</label>
    <input id="name" name="name" value="{{ old('name') }}" required autofocus placeholder="Nama sesuai KTP/kartu anggota">

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com">

    <label for="member_id">ID anggota perpustakaan <span class="muted" style="font-weight:400">(opsional)</span></label>
    <input id="member_id" name="member_id" value="{{ old('member_id') }}" placeholder="contoh: AGT0001">

    <div class="row" style="margin-top:0">
        <div>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Min. 8 karakter">
        </div>
        <div>
            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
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

    <button class="btn block" style="margin-top:1.3rem">Daftar</button>
</form>

<p class="fp-foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
