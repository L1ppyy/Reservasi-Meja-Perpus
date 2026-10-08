@extends('layouts.app')
@section('title', 'Denah Meja')
@section('content')
<div class="page-head anim-in">
    <div>
        <h1>Denah &amp; status meja</h1>
        <span class="muted">Diperbarui otomatis setiap 10 detik. Klik meja untuk memesan.</span>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('bookings.create') }}"><x-icon name="plus" :size="16"/>Booking meja</a>
    </div>
</div>

<div class="legend anim-in">
    <span><span class="dot available"></span>Tersedia</span>
    <span><span class="dot in_use"></span>Sedang digunakan</span>
    <span><span class="dot booked"></span>Sudah dibooking</span>
    <span><span class="dot almost"></span>Hampir selesai</span>
</div>

@if($mine->count())
<section class="card anim-in">
    <h2>Booking Anda</h2>
    <div class="table-wrap"><table>
        <tr><th>Meja</th><th>Tanggal</th><th>Waktu</th><th>Status</th><th></th></tr>
        @foreach($mine as $b)
        <tr>
            <td><strong>{{ $b->desk->code }}</strong></td>
            <td>{{ $b->start_at->format('d/m/Y') }}</td>
            <td>{{ $b->start_at->format('H:i') }} – {{ $b->end_at->format('H:i') }}</td>
            <td><span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span></td>
            <td><a class="btn sm ghost" href="{{ route('bookings.show', $b) }}">Detail</a></td>
        </tr>
        @endforeach
    </table></div>
</section>
@endif

<div id="board"></div>
@endsection

@push('scripts')
<script>
initBoard({
    el: document.getElementById('board'),
    url: @json(url('/api/desks/status')),
    bookUrl: @json(route('bookings.create')),
    interval: 10000,
    initial: @json($payload)
});
</script>
@endpush
