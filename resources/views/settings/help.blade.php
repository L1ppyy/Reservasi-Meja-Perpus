@extends('settings.layout')
@section('title', 'Bantuan & FAQ')

@section('panel')
<section class="card sset-card">
    <header class="sset-head">
        <h2>Bantuan &amp; FAQ</h2>
        <p class="muted">Panduan singkat memakai {{ $appName }}.</p>
    </header>

    <div class="help-search">
        <x-icon name="search" :size="18"/>
        <input id="faq-search" type="search" placeholder="Cari bantuan, mis. check-in, batal, perpanjang…" autocomplete="off" aria-label="Cari bantuan">
    </div>
</section>

<section class="card sset-card">
    <h3>Mulai cepat</h3>
    <div class="quick-steps">
        <div class="step"><b><span class="no">1</span>Pilih meja</b><p>Lihat <a href="{{ route('denah') }}">denah meja</a> untuk tahu meja yang kosong.</p></div>
        <div class="step"><b><span class="no">2</span>Booking</b><p>Pilih tanggal, durasi, dan jam mulai di menu <a href="{{ route('bookings.create') }}">Booking meja</a>.</p></div>
        <div class="step"><b><span class="no">3</span>Check-in</b><p>Datang ke meja lalu <a href="{{ route('scan') }}">scan QR</a> yang tertempel di meja.</p></div>
        <div class="step"><b><span class="no">4</span>Selesai</b><p>Tekan Check-out saat selesai, atau perpanjang bila masih perlu.</p></div>
    </div>
</section>

@if($isAdmin && $qrLocal)
<div class="callout" role="note">
    <x-icon name="alert" :size="18"/>
    <div><b>Perhatian petugas:</b> APP_URL saat ini <b>{{ $qrBase }}</b> adalah alamat lokal. QR meja yang dicetak sekarang tidak bisa dibuka dari HP pengunjung. Ubah APP_URL ke alamat situs yang sebenarnya sebelum mencetak QR.</div>
</div>
@endif

<section class="card sset-card" id="faq-card">
    @foreach($groups as $g)
        <div class="faq-group">
            <h3>{{ $g['title'] }}</h3>
            @foreach($g['items'] as $f)
                <details class="faq">
                    <summary>{{ $f['q'] }}</summary>
                    <div class="faq-a">{!! $f['a'] !!}</div>
                </details>
            @endforeach
        </div>
    @endforeach
    <p id="faq-empty" class="muted" hidden>Tidak ada hasil. Coba kata kunci lain atau hubungi petugas perpustakaan.</p>
</section>

<section class="card sset-card">
    <h3>Masih butuh bantuan?</h3>
    @if(count($contacts) > 0)
        <ul class="contact-list">
            @foreach($contacts as $c)
                <li>
                    <span class="ct-label">{{ $c['label'] }}</span>
                    @if($c['href'])
                        <a href="{{ $c['href'] }}">{{ $c['value'] }}</a>
                    @else
                        <span>{{ $c['value'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="muted" style="margin:.3rem 0 0">Silakan tanyakan langsung kepada petugas di meja layanan Perpustakaan & Galeri Kota Bogor.</p>
    @endif
</section>

<p class="about">{{ $appName }} · Perpustakaan & Galeri Kota Bogor · Versi {{ $version }}</p>
@endsection
