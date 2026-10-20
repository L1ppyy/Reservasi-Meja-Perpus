<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#171948">
    <title>@yield('title', 'Masuk') | Perpustakaan & Galeri Kota Bogor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="is-guest" data-server-time="{{ now()->toIso8601String() }}">
@php
    $demo = [
        ['01', 'available'], ['02', 'in_use', 4331], ['03', 'available'], ['04', 'booked'],
        ['05', 'almost', 512], ['06', 'available'], ['07', 'in_use', 2760], ['08', 'available'],
        ['09', 'booked'], ['10', 'available'], ['11', 'in_use', 1180], ['12', 'available'],
    ];
    $demoLabel = ['available' => 'Tersedia', 'booked' => 'Dibooking'];
    $demoDot   = ['available' => 'available', 'in_use' => 'in_use', 'almost' => 'almost', 'booked' => 'booked'];
@endphp

{{-- Tampil hanya di layar sempit (HP) — pengganti panel kiri yang disembunyikan di mobile --}}
<div class="mobile-brand-bar">
    <x-brand-logo variant="mark" :size="52"/>
    <div class="txt">
        <b>Perpustakaan & Galeri Kota Bogor</b>
        <small>Libra Seat</small>
    </div>
</div>

<div class="split">
    <aside class="brandpane">
        <div class="bp-top">
            <x-brand-logo variant="mark" :size="48"/>
            <div><b>Perpustakaan & Galeri Kota Bogor</b><small>Libra Seat</small></div>
        </div>

        <div class="bp-body">
            <h1>Temukan Ruang Tenangmu, Rencanakan Waktu Belajarmu.</h1>
            <p>Cek ketersediaan meja secara real-time, tentukan durasi belajarmu, dan nikmati suasana membaca yang tenang di Perpustakaan & Galeri Kota Bogor.</p>

            <ul class="bp-features">
                <li><span class="fi"><x-icon name="activity" :size="15"/></span>Status meja realtime</li>
                <li><span class="fi"><x-icon name="bell" :size="15"/></span>Notifikasi waktu otomatis</li>
                <li><span class="fi"><x-icon name="qr" :size="15"/></span>Check-in cukup scan QR</li>
            </ul>

            <div class="demo" aria-hidden="true">
                @foreach($demo as $i => $d)
                    <div class="dtile s-{{ $d[1] }}" style="--i: {{ $i }}">
                        <div class="dtop"><b>Meja {{ $d[0] }}</b><span class="dot {{ $demoDot[$d[1]] }}"></span></div>
                        @if(isset($d[2]))
                            <span class="num" data-demo-seconds="{{ $d[2] }}" data-short>--:--</span>
                        @else
                            <span>{{ $demoLabel[$d[1]] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bp-foot">
            <span class="chip">Ruang Baca R.A. Lasminingrat</span>
            <span class="chip">Ruang Baca Saleh Danasmita</span>
            <span class="chip">Ruang Referensi</span>
            <span class="chip">Ruang Multimedia</span>
        </div>
    </aside>

    <section class="formpane">
        <div class="fp-in">
            @include('partials.alerts')
            @yield('content')
        </div>
    </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
