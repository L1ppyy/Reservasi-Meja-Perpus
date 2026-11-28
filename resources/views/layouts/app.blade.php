<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#171948">
    <title>@yield('title', 'Libra Seat') | Perpustakaan & Galeri Kota Bogor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Di HP, menu Pengaturan sudah ada di tab bawah; ikon di navbar atas disembunyikan agar tidak meluap. --}}
    <style>@media(max-width:820px){.me .me-gear{display:none}}</style>
    @stack('head')
</head>
@php
    $user    = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $unreadNotificationCount = $user ? $user->unreadNotifications()->where('type', \App\Notifications\BookingInAppNotification::class)->count() : 0;
    $initials = $user ? collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') : '';
@endphp
<body class="{{ $isAdmin ? 'is-admin' : 'is-member' }}"
      data-server-time="{{ now()->toIso8601String() }}"
      data-member="{{ $user && !$isAdmin ? 1 : 0 }}"
      data-api-mine="{{ url('/api/my-active') }}">

@if($isAdmin)
<div class="shell">
    <aside class="side" id="side" aria-label="Menu admin">
        <a class="side-brand" href="{{ route('admin.dashboard') }}">
            <x-brand-logo variant="mark" :size="38"/>
            <span><b>Libra Seat</b><small>Perpustakaan & Galeri Kota Bogor</small></span>
        </a>

        <nav class="side-nav">
            <div class="side-group">Ringkasan</div>
            <a class="sitem {{ request()->routeIs('admin.dashboard') ? 'on' : '' }}" href="{{ route('admin.dashboard') }}"><x-icon name="dashboard"/>Dashboard</a>
            <a class="sitem {{ request()->routeIs('admin.monitoring') ? 'on' : '' }}" href="{{ route('admin.monitoring') }}"><x-icon name="activity"/>Monitoring realtime</a>

            <div class="side-group">Pengelolaan</div>
            <a class="sitem {{ request()->routeIs('admin.desks.*') ? 'on' : '' }}" href="{{ route('admin.desks.index') }}"><x-icon name="desks"/>Kelola meja</a>
            <a class="sitem {{ request()->routeIs('admin.bookings.*') ? 'on' : '' }}" href="{{ route('admin.bookings.index') }}"><x-icon name="list"/>Kelola booking</a>
            <a class="sitem {{ request()->routeIs('admin.users.*') ? 'on' : '' }}" href="{{ route('admin.users.index') }}"><x-icon name="users"/>Kelola pengguna</a>

            <div class="side-group">Analisis</div>
            <a class="sitem {{ request()->routeIs('admin.reports.*') ? 'on' : '' }}" href="{{ route('admin.reports.index') }}"><x-icon name="chart"/>Laporan</a>

            <div class="side-group">Akun</div>
            <a class="sitem {{ request()->routeIs('notifications.*') ? 'on' : '' }}" href="{{ route('notifications.index') }}"><x-icon name="bell"/>Notifikasi @if($unreadNotificationCount)<span class="nav-notif-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</a>
            <a class="sitem {{ request()->routeIs('settings.*') ? 'on' : '' }}" href="{{ route('settings.profile') }}"><x-icon name="settings"/>Pengaturan</a>
        </nav>

        <div class="side-user">
            <span class="avatar">{{ $initials }}</span>
            <span class="who"><b>{{ $user->name }}</b><small>Administrator</small></span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="icon-btn" title="Keluar" aria-label="Keluar"><x-icon name="logout"/></button>
            </form>
        </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="content">
        <div class="mobilebar">
            <button class="icon-btn" type="button" data-side-toggle aria-label="Buka menu"><x-icon name="menu" :size="22"/></button>
            <x-brand-logo variant="mark" :size="28"/>
            <b>Libra Seat</b>
        </div>
        <main class="wrap">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>

@else
<header class="mnav no-print">
    <div class="mnav-in">
        <a class="brand" href="{{ url('/') }}">
            <x-brand-logo variant="mark" :size="36"/>
            <span><b>Libra Seat</b><small>Perpustakaan & Galeri Kota Bogor</small></span>
        </a>
        <nav class="links" aria-label="Menu utama">
            <a class="mlink {{ request()->routeIs('denah') ? 'on' : '' }}" href="{{ route('denah') }}"><x-icon name="desks"/>Denah meja</a>
            <a class="mlink {{ request()->routeIs('bookings.create') ? 'on' : '' }}" href="{{ route('bookings.create') }}"><x-icon name="calendar"/>Booking meja</a>
            <a class="mlink {{ request()->routeIs('bookings.index', 'bookings.show') ? 'on' : '' }}" href="{{ route('bookings.index') }}"><x-icon name="clock"/>Riwayat</a>
            <a class="mlink {{ request()->routeIs('scan', 'checkin.*') ? 'on' : '' }}" href="{{ route('scan') }}"><x-icon name="qr"/>Scan QR</a>
        </nav>
        <div class="me">
            <span class="avatar">{{ $initials }}</span>
            <span class="me-name">{{ $user->name }}</span>
            <a class="icon-btn notification-nav" href="{{ route('notifications.index') }}" title="Notifikasi" aria-label="Notifikasi"><x-icon name="bell"/>@if($unreadNotificationCount)<span class="nav-notif-count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>@endif</a>
            <a class="icon-btn me-gear" href="{{ route('settings.profile') }}" title="Pengaturan" aria-label="Pengaturan"><x-icon name="settings"/></a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="icon-btn" title="Keluar" aria-label="Keluar"><x-icon name="logout"/></button>
            </form>
        </div>
    </div>
</header>

<main class="wrap">
    @include('partials.alerts')
    @yield('content')
</main>

<nav class="tabbar no-print" aria-label="Menu utama">
    <a class="{{ request()->routeIs('denah') ? 'on' : '' }}" href="{{ route('denah') }}"><x-icon name="desks" :size="22"/><span>Denah</span></a>
    <a class="{{ request()->routeIs('bookings.create') ? 'on' : '' }}" href="{{ route('bookings.create') }}"><x-icon name="calendar" :size="22"/><span>Booking</span></a>
    <a class="{{ request()->routeIs('bookings.index', 'bookings.show') ? 'on' : '' }}" href="{{ route('bookings.index') }}"><x-icon name="clock" :size="22"/><span>Riwayat</span></a>
    <a class="{{ request()->routeIs('scan', 'checkin.*') ? 'on' : '' }}" href="{{ route('scan') }}"><x-icon name="qr" :size="22"/><span>Scan</span></a>
    <a class="{{ request()->routeIs('settings.*') ? 'on' : '' }}" href="{{ route('settings.profile') }}"><x-icon name="settings" :size="22"/><span>Pengaturan</span></a>
</nav>

<div id="session-pill" class="session-pill no-print" aria-live="polite">
    <span class="live-dot"></span>
    <span>Sesi di <b id="sp-desk"></b></span>
    <b id="sp-time" class="num">00:00:00</b>
    <a id="sp-link" href="#">Detail</a>
    <button id="sp-notif" type="button" hidden><x-icon name="bell" :size="14"/>Aktifkan notifikasi</button>
</div>
@endif

<div id="toasts" aria-live="polite"></div>
@if($user)
<script>
(() => {
    const endpoint = @json(route('notifications.unread-count'));
    const notificationsUrl = @json(route('notifications.index'));

    let inFlight = false;
    let intervalId = null;

    const update = async () => {
        if (document.hidden || inFlight) return;

        inFlight = true;

        try {
            const response = await fetch(endpoint, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!response.ok) return;

            const data = await response.json();

            document.querySelectorAll('.notification-nav .nav-notif-count, .side-nav .sitem .nav-notif-count').forEach((node) => node.remove());

            if (data.count > 0) {
                document.querySelectorAll('.notification-nav, .side-nav .sitem[href="' + notificationsUrl + '"]').forEach((link) => {
                    const badge = document.createElement('span');
                    badge.className = 'nav-notif-count';
                    badge.textContent = data.count > 99 ? '99+' : data.count;
                    link.appendChild(badge);
                });
            }
        } catch (_) {
            /* badge diperbarui lagi pada polling berikutnya */
        } finally {
            inFlight = false;
        }
    };

    const startPolling = () => {
        if (intervalId === null) {
            intervalId = window.setInterval(update, 30000);
        }
    };

    const stopPolling = () => {
        if (intervalId !== null) {
            window.clearInterval(intervalId);
            intervalId = null;
        }
    };

    if (!document.hidden) {
        startPolling();
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopPolling();
        } else {
            update();
            startPolling();
        }
    });
})();
</script>
@endif
@stack('scripts')
</body>
</html>
