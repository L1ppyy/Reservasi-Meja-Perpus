@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<h1>Selamat datang kembali</h1>
<p class="lead">Masuk untuk melihat denah meja dan membuat booking.</p>

<form method="POST" action="{{ route('login') }}">
    @csrf
    <label for="login">Email atau ID anggota</label>
    <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus placeholder="nama@email.com atau AGT0001">

    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required placeholder="••••••••">

    <label class="check" style="margin-top:.9rem"><input type="checkbox" name="remember" value="1"> Ingat saya</label>

    <button class="btn block" style="margin-top:1.3rem">Masuk</button>
</form>

<div class="demo-creds">
    <b>Contoh akun admin:</b> admin@perpus.test / admin12345<br>
    <b>Contoh akun pengunjung:</b> member@perpus.test / member12345
</div>

<p class="fp-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
@endsection
