<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reservasi Meja') · Perpustakaan Kota Bogor</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-server-time="{{ now()->toIso8601String() }}"
      data-member="{{ auth()->check() && !auth()->user()->isAdmin() ? 1 : 0 }}"
      data-api-mine="{{ url('/api/my-active') }}">

@auth
<header class="topbar no-print">
    <div class="in">
        <a class="brand" href="{{ url('/') }}">📚 <span>Reservasi Meja<small>Perpustakaan Kota Bogor</small></span></a>
        <nav class="nav">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">Dashboard</a>
                <a href="{{ route('admin.monitoring') }}" class="{{ request()->routeIs('admin.monitoring') ? 'on' : '' }}">Monitoring</a>
                <a href="{{ route('admin.desks.index') }}" class="{{ request()->routeIs('admin.desks.*') ? 'on' : '' }}">Kelola Meja</a>
                <a href="{{ route('admin.bookings.index') }}" class="{{ request()->routeIs('admin.bookings.*') ? 'on' : '' }}">Booking</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'on' : '' }}">Pengguna</a>
                <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'on' : '' }}">Laporan</a>
            @else
                <a href="{{ route('denah') }}" class="{{ request()->routeIs('denah') ? 'on' : '' }}">Denah Meja</a>
                <a href="{{ route('bookings.create') }}" class="{{ request()->routeIs('bookings.create') ? 'on' : '' }}">Booking Meja</a>
                <a href="{{ route('bookings.index') }}" class="{{ request()->routeIs('bookings.index', 'bookings.show') ? 'on' : '' }}">Riwayat</a>
                <a href="{{ route('scan') }}" class="{{ request()->routeIs('scan') ? 'on' : '' }}">Scan QR</a>
            @endif
        </nav>
        <div class="userbox">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form>
        </div>
    </div>
</header>

@if(!auth()->user()->isAdmin())
<div id="active-bar" class="active-bar no-print" hidden>
    <div class="in">
        <span>⏱️ Sesi berjalan di <b id="ab-desk"></b></span>
        <span>Sisa waktu: <b id="ab-time" class="mono">00:00:00</b></span>
        <a id="ab-link" href="#">Lihat detail</a>
        <button id="ab-notif" type="button" hidden>🔔 Aktifkan notifikasi</button>
    </div>
</div>
@endif
@endauth

<main>
    @if(session('success'))<div class="alert ok">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert err">
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

<div id="toasts" aria-live="polite"></div>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
