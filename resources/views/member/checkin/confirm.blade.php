@extends('layouts.app')
@section('title', 'Check-in Meja')
@section('content')
<div style="max-width:420px;margin:0 auto">
    <div class="card anim-in" style="text-align:center">
        <h1 style="margin-bottom:.1rem">Check-in {{ $desk->code }}</h1>
        <p class="muted">{{ $desk->zone }}</p>

        @if($booking)
            <dl class="detail" style="text-align:left;margin:1rem 0">
                <dt>Booking</dt><dd class="num">{{ $booking->code }}</dd>
                <dt>Tanggal</dt><dd>{{ $booking->start_at->format('d/m/Y') }}</dd>
                <dt>Waktu</dt><dd>{{ $booking->start_at->format('H:i') }} – {{ $booking->end_at->format('H:i') }}</dd>
            </dl>
            <p>Booking Anda cocok dengan meja ini. Waktu penggunaan akan mulai berjalan saat Anda check-in.</p>
            <form method="POST" action="{{ route('checkin.store', $token) }}">
                @csrf<button class="btn block"><x-icon name="check" :size="16"/>Check-in sekarang</button>
            </form>
        @else
            <div class="alert err" style="text-align:left;margin:1rem 0 0"><x-icon name="alert" :size="18"/><div>{{ $error }}</div></div>
            <p style="margin-top:1rem"><a class="btn ghost block" href="{{ route('denah') }}">Lihat denah meja</a></p>
        @endif
    </div>
</div>
@endsection
