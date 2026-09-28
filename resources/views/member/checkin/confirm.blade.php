@extends('layouts.app')
@section('title', 'Check-in Meja')
@section('content')
<div class="auth">
    <div class="card">
        <h1>Check-in {{ $desk->code }}</h1>
        <p class="muted">{{ $desk->zone }}</p>

        @if($booking)
            <dl class="detail">
                <dt>Booking</dt><dd class="mono">{{ $booking->code }}</dd>
                <dt>Tanggal</dt><dd>{{ $booking->start_at->format('d/m/Y') }}</dd>
                <dt>Waktu</dt><dd>{{ $booking->start_at->format('H:i') }} – {{ $booking->end_at->format('H:i') }}</dd>
            </dl>
            <p>Booking Anda cocok dengan meja ini. Waktu penggunaan akan mulai berjalan saat Anda check-in.</p>
            <form method="POST" action="{{ route('checkin.store', $token) }}">
                @csrf<button class="btn" style="width:100%">✅ Check-in Sekarang</button>
            </form>
        @else
            <div class="alert err" style="margin:1rem 0 0">{{ $error }}</div>
            <p><a class="btn ghost" href="{{ route('denah') }}">Lihat denah meja</a></p>
        @endif
    </div>
</div>
@endsection
