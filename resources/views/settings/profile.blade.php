@extends('settings.layout')
@section('title', 'Profil')

@section('panel')
<section class="card sset-card">
    <header class="sset-head">
        <h2>Profil</h2>
        <p class="muted">Data akun yang Anda pakai di {{ config('app.name') }}.</p>
    </header>

    <div class="profile-id">
        <span class="avatar lg">{{ $initials }}</span>
        <div>
            <b>{{ $user->name }}</b>
            <small>{{ $roleLabel }} · Anggota sejak {{ $memberSince }}</small>
        </div>
    </div>

    <dl class="kv">
        <div><dt>ID anggota</dt><dd>{{ $user->member_id ?: '-' }}</dd></div>
        <div><dt>Total booking</dt><dd>{{ $totalBookings }}</dd></div>
        <div><dt>Masuk dengan</dt><dd>{{ $loginMethod }}</dd></div>
    </dl>

    <form method="POST" action="{{ route('settings.profile.update') }}" id="profile-form" data-email="{{ $user->email }}">
        @csrf
        @method('PUT')

        <label for="name">Nama lengkap</label>
        <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required autocomplete="name">

        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="150" required autocomplete="email" {{ $hasPassword ? '' : 'readonly' }}>
        @if($hasPassword)
            <small class="hint">Email dipakai untuk reset password, jadi pastikan masih aktif.</small>
        @else
            <small class="hint">Email ini berasal dari akun Google Anda. Untuk menggantinya, <a href="{{ route('settings.security') }}">buat password di Keamanan</a> terlebih dahulu.</small>
        @endif

        <div id="email-confirm" class="reveal" {{ $errors->has('current_password') ? '' : 'hidden' }}>
            <label for="current_password">Password saat ini</label>
            <div class="pw">
                <input id="current_password" type="password" name="current_password" autocomplete="current-password">
                <button type="button" class="pw-toggle" data-toggle-pw aria-pressed="false">Tampilkan</button>
            </div>
            <small class="hint">Diperlukan untuk mengganti email, demi keamanan akun Anda.</small>
        </div>

        <p class="actions"><button class="btn">Simpan perubahan</button></p>
    </form>

    <p class="hint" style="margin-top:1.2rem">ID anggota tidak bisa diubah sendiri. Jika datanya keliru, hubungi petugas perpustakaan.</p>
</section>
@endsection
