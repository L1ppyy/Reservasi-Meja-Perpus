@extends('layouts.guest')
@section('title', 'Lupa Password')
@section('content')
<h1>Lupa password?</h1>
<p class="lead">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.</p>

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="nama@email.com">
    <small class="muted">Gunakan email yang dipakai saat mendaftar. Mohon maaf, reset lewat ID anggota belum tersedia.</small>

    <!-- Widget reCAPTCHA -->
    <div class="mb-3" style="margin-top:1rem">
        {!! NoCaptcha::display() !!}
        @if ($errors->has('g-recaptcha-response'))
            <span class="text-danger small">
                <strong>{{ $errors->first('g-recaptcha-response') }}</strong>
            </span>
        @endif
    </div>

    <button class="btn block" style="margin-top:1.3rem">Kirim Tautan Reset</button>
</form>

<p class="fp-foot"><a href="{{ route('login') }}">&larr; Kembali ke halaman masuk</a></p>

{!! NoCaptcha::renderJs() !!}
@endsection
