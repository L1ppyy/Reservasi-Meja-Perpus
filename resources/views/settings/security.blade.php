@extends('settings.layout')
@section('title', 'Keamanan')

@section('panel')
<section class="card sset-card">
    <header class="sset-head">
        <h2>{{ $hasPassword ? 'Ganti password' : 'Buat password' }}</h2>
        <p class="muted">
            @if($hasPassword)
                Gunakan password yang kuat dan tidak dipakai di situs lain.
            @else
                Akun Anda masuk lewat Google. Buat password agar Anda juga bisa masuk dengan email dan password, dan untuk mengganti email.
            @endif
        </p>
    </header>

    <form method="POST" action="{{ route('settings.password.update') }}" autocomplete="off">
        @csrf
        @method('PUT')

        @if($hasPassword)
            <label for="current_password">Password saat ini</label>
            <div class="pw">
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                <button type="button" class="pw-toggle" data-toggle-pw aria-pressed="false">Tampilkan</button>
            </div>
        @endif

        <label for="password">Password baru</label>
        <div class="pw">
            <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw-toggle" data-toggle-pw aria-pressed="false">Tampilkan</button>
        </div>
        <div class="strength" aria-hidden="true"><i id="strength-bar"></i></div>
        <div class="strength-label" id="strength-label" aria-live="polite"></div>

        <label for="password_confirmation">Ulangi password baru</label>
        <div class="pw">
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw-toggle" data-toggle-pw aria-pressed="false">Tampilkan</button>
        </div>
        <small class="hint">Minimal 8 karakter. Setelah {{ $hasPassword ? 'diganti' : 'dibuat' }}, semua perangkat lain otomatis keluar dari akun Anda.</small>

        <p class="actions"><button class="btn">{{ $hasPassword ? 'Ganti password' : 'Buat password' }}</button></p>
    </form>
</section>

@if($googleEnabled || $googleLinked)
<section class="card sset-card">
    <header class="sset-head">
        <h2>Akun Google</h2>
        <p class="muted">Masuk lebih cepat dengan satu klik, tanpa mengetik email dan password.</p>
    </header>

    @if($googleLinked)
        <div class="google-row">
            <span class="g-ico">@include('auth._google-icon', ['size' => 22])</span>
            <div><b>Terhubung</b><small>Anda bisa masuk lewat tombol “Masuk dengan Google” di halaman masuk.</small></div>
        </div>

        @if($hasPassword)
            <form method="POST" action="{{ route('settings.google.unlink') }}" style="margin-top:1rem">
                @csrf
                <button class="btn ghost sm">Putuskan Google</button>
            </form>
        @else
            <p class="hint" style="margin-top:.8rem">Buat password di atas terlebih dahulu jika ingin memutuskan Google, agar Anda tetap bisa masuk.</p>
        @endif
    @else
        <div class="google-row">
            <span class="g-ico">@include('auth._google-icon', ['size' => 22])</span>
            <div><b>Belum terhubung</b><small>Hubungkan akun Google Anda ke akun ini.</small></div>
        </div>
        <p class="actions"><a class="btn ghost" href="{{ route('settings.google.link') }}">Hubungkan akun Google</a></p>
    @endif
</section>
@endif

@if($driverOk)
<section class="card sset-card">
    <header class="sset-head">
        <h2>Perangkat yang sedang masuk</h2>
        <p class="muted">Perangkat yang saat ini memakai akun Anda. Jika ada yang tidak Anda kenali, keluarkan lalu ganti password.</p>
    </header>

    <ul class="devices">
        @foreach($devices as $d)
            <li class="device {{ $d['current'] ? 'current' : '' }}">
                <span class="dv-ico"><x-icon :name="$d['mobile'] ? 'phone' : 'monitor'" :size="20"/></span>
                <div>
                    <b>{{ $d['label'] }}@if($d['current']) <span class="tag">Perangkat ini</span>@endif</b>
                    <small>{{ $d['ip'] }} · Aktif {{ $d['last'] }}</small>
                </div>
            </li>
        @endforeach
    </ul>

    @if($otherCount > 0)
        <form method="POST" action="{{ route('settings.sessions.logout-others') }}" style="margin-top:1rem">
            @csrf
            @if($hasPassword)
                <label for="lo_password">Password saat ini</label>
                <div class="pw">
                    <input id="lo_password" type="password" name="current_password" required autocomplete="current-password">
                    <button type="button" class="pw-toggle" data-toggle-pw aria-pressed="false">Tampilkan</button>
                </div>
            @endif
            <p class="actions"><button class="btn danger">Keluar dari {{ $otherCount }} perangkat lain</button></p>
        </form>
    @else
        <p class="muted" style="margin:1rem 0 0">Tidak ada perangkat lain yang sedang masuk.</p>
    @endif
</section>
@endif
@endsection
