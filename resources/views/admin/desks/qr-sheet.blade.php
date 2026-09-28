@extends('layouts.app')
@section('title', 'QR Code Meja')
@section('content')
<div class="page-head no-print">
    <div><h1>QR Code Meja</h1>
    <span class="muted">Cetak lalu tempel di masing-masing meja. QR mengarah ke <span class="mono">{{ rtrim(config('app.url'), '/') }}</span> — pastikan APP_URL sudah benar.</span></div>
    <button class="btn" onclick="window.print()">🖨️ Cetak</button>
</div>

<div class="qr-grid">
@foreach($desks as $d)
    <div class="qr-card">
        <div class="muted">Perpustakaan Kota Bogor</div>
        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(220)->margin(1)->errorCorrection('M')->generate($d->checkinUrl()) !!}
        <h2>{{ $d->code }}</h2>
        <div class="muted">{{ $d->zone }}</div>
        <p style="margin:.6rem 0 0"><strong>Scan untuk check-in</strong><br><small class="muted">Login dulu, lalu scan QR ini saat tiba di meja</small></p>
    </div>
@endforeach
</div>
@endsection
