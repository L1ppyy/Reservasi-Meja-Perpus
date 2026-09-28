@extends('layouts.app')
@section('title', 'Registrasi')
@section('content')
<div class="auth">
    <div class="hero-mark">
        <div class="logo">📚</div>
        <div><h1>Buat Akun</h1><span class="muted">Untuk memesan meja baca</span></div>
    </div>
    <div class="card">
        <form method="POST" action="{{ route('register') }}">
            @csrf
            <label for="name">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name') }}" required autofocus>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>

            <label for="member_id">ID anggota perpustakaan <small class="muted">(opsional)</small></label>
            <input id="member_id" name="member_id" value="{{ old('member_id') }}" placeholder="contoh: AGT0001">

            <label for="password">Password <small class="muted">(min. 8 karakter)</small></label>
            <input id="password" type="password" name="password" required autocomplete="new-password">

            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

            <p><button class="btn" style="width:100%">Daftar</button></p>
        </form>
        <p class="muted" style="margin-bottom:0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</div>
@endsection
