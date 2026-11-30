@extends('layouts.app')
@section('title', 'Detail Booking')
@section('content')
<div class="page-head anim-in">
    <div><h1>Detail booking</h1><span class="muted num">{{ $booking->code }}</span></div>
    <span class="badge badge-{{ $booking->status }}">{{ $booking->status_label }}</span>
</div>

<div class="grid-2 stagger">
    <section class="card">
        <h2>Informasi</h2>
        <dl class="detail">
            <dt>Nomor meja</dt><dd>{{ $booking->desk->code }} <small class="muted">· {{ $booking->desk->zone }}</small></dd>
            <dt>Tanggal</dt><dd>{{ $booking->start_at->format('d/m/Y') }}</dd>
            <dt>Jam mulai</dt><dd>{{ $booking->start_at->format('H:i') }}</dd>
            <dt>Jam selesai</dt><dd>{{ $booking->end_at->format('H:i') }}@if($booking->extended_minutes) <small class="muted">(diperpanjang {{ $booking->extended_minutes }} menit)</small>@endif</dd>
            <dt>Tujuan penggunaan</dt><dd>{{ $booking->purpose_label }}@if($booking->purpose === 'lainnya' && $booking->purpose_detail) <small class="muted">· {{ $booking->purpose_detail }}</small>@endif</dd>
            <dt>Status booking</dt><dd>{{ $booking->status_label }}</dd>
            @if($booking->checked_in_at)<dt>Check-in</dt><dd>{{ $booking->checked_in_at->format('H:i') }}</dd>@endif
            @if($booking->checked_out_at)<dt>Check-out</dt><dd>{{ $booking->checked_out_at->format('H:i') }}</dd>@endif
            @if($booking->cancel_reason)<dt>Keterangan</dt><dd>{{ $booking->cancel_reason }}</dd>@endif
        </dl>
    </section>

    <section class="card">
    @if($booking->status === 'active')
        <h2>⏱️ Sisa waktu</h2>
        <div class="big-count num" data-countdown="{{ $booking->end_at->toIso8601String() }}">--:--:--</div>
        <p class="muted" style="text-align:center;margin-top:0">Notifikasi muncul 15 menit, 5 menit, dan saat waktu habis.</p>

        <h3>Perpanjang waktu</h3>
        <div class="extend">
            @foreach($extendOptions as $m => $err)
                <form class="inline" method="POST" action="{{ route('bookings.extend', $booking) }}">
                    @csrf<input type="hidden" name="minutes" value="{{ $m }}">
                    <button class="btn ghost sm" type="submit" data-processing-label="Memproses..." @disabled($err) @if($err) title="{{ $err }}" @endif>
                        <span>+{{ $m }} menit</span>
                    </button>
                </form>
            @endforeach
        </div>
        @php($blocked = collect($extendOptions)->filter()->first())
        @if($blocked)<p class="muted"><small>Perpanjangan terbatas: {{ $blocked }}</small></p>@endif

        <hr style="border:0;border-top:1px solid var(--line);margin:1.1rem 0">
        <form method="POST" action="{{ route('bookings.checkout', $booking) }}" onsubmit="return confirm('Selesai lebih awal dan check-out sekarang?')">
        @csrf <button class="btn danger block" type="submit" data-processing-label="Memproses check-out...">
                        <span>Check-out (selesai lebih awal)</span>
        </button>
        </form>

    @elseif($booking->status === 'booked')
        <h2>QR Check-in</h2>
        <ol class="steps">
            <li>Datang ke <strong>{{ $booking->desk->code }}</strong> mulai {{ $booking->start_at->copy()->subMinutes(config('library.checkin_early'))->format('H:i') }}.</li>
            <li>Scan QR yang ada di meja (kamera HP atau tombol di bawah).</li>
            <li>Sistem memastikan Anda memang pemilik booking meja ini, lalu waktu mulai berjalan.</li>
        </ol>
        <p class="muted"><small>Batas check-in {{ $booking->start_at->copy()->addMinutes(config('library.checkin_grace'))->format('H:i') }}. Lewat dari itu booking dianggap tidak hadir dan meja dilepas.</small></p>
        <a class="btn block" href="{{ route('scan') }}"><x-icon name="qr" :size="16"/>Scan QR meja</a>
        <form class="inline" method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan booking ini?')" style="display:block;margin-top:.6rem">
            @csrf <button class="btn ghost block" type="submit" data-processing-label="Memproses pembatalan...">
    <span>Batalkan booking</span>
</button>
        </form>
    @else
        <h2>Sesi {{ strtolower($booking->status_label) }}</h2>
        @if($booking->status === 'completed')
            <p>Lama pemakaian: <strong>{{ $booking->used_minutes }} menit</strong>. Terima kasih sudah menggunakan meja baca!</p>
        @endif
        <a class="btn" href="{{ route('bookings.create', ['desk' => $booking->desk_id]) }}">Booking lagi</a>
    @endif
    </section>
</div>

@push('scripts')
<script>
(function () {
    document.querySelectorAll('form').forEach(form => {
        const button = form.querySelector('[data-processing-label]');
        if (!button) return;

        let submitting = false;

        form.addEventListener('submit', function (event) {
            if (submitting) {
                event.preventDefault();
                return;
            }

            submitting = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = button.dataset.processingLabel;
        });
    });
})();
</script>
@endpush
@endsection
