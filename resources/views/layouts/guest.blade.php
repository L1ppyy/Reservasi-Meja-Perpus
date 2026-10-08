<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#171948">
    <title>@yield('title', 'Masuk') | Perpustakaan Kota Bogor</title>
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
@endphp
<div class="split">
    <aside class="brandpane">
        <div class="bp-top">
            <span class="logo-mark lg"><x-icon name="book" :size="24"/></span>
            <div><b>Perpustakaan Kota Bogor</b><small>Reservasi meja baca</small></div>
        </div>

        <div class="bp-body">
            <h1>Pesan meja baca dari mana saja.</h1>
            <p>Lihat meja yang kosong, booking di jam yang Anda mau, lalu check-in dengan scan QR di meja.</p>

            <div class="demo" aria-hidden="true">
                @foreach($demo as $i => $d)
                    <div class="dtile s-{{ $d[1] }}" style="--i: {{ $i }}">
                        <b>Meja {{ $d[0] }}</b>
                        @if(isset($d[2]))
                            <span class="num" data-demo-seconds="{{ $d[2] }}" data-short>--:--</span>
                        @else
                            <span>{{ $demoLabel[$d[1]] }}</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="demo-note">Contoh tampilan denah meja</p>
        </div>

        <div class="bp-foot">Ruang Baca Lasminingrat, Ruang Baca Saleh Danasmita, Ruang Referensi, dan Ruang Multimedia</div>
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
