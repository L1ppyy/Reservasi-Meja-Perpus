@extends('layouts.guest')
@section('title', 'Atur Ulang Password')
@section('content')
<h1>Atur ulang password</h1>
<p class="lead">Buat password baru untuk akun Anda.</p>

<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus placeholder="nama@email.com">

    <div class="row" style="margin-top:0">
        <div>
            <label for="password">Password baru</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" placeholder="Min. 8 karakter">
        </div>
        <div>
            <label for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>

    <button class="btn block" style="margin-top:1.3rem">Simpan Password Baru</button>
</form>

<p class="fp-foot"><a href="{{ route('login') }}">&larr; Kembali ke halaman masuk</a></p>
@endsection
