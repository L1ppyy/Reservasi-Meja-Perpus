@extends('layouts.app')
@section('title', 'Denah Meja')
@section('content')
<div class="page-head anim-in">
    <div>
        <h1>Denah &amp; status meja</h1>
        <span class="muted">Pilih ruangan, lalu klik meja untuk memesan. Diperbarui otomatis setiap 10 detik.</span>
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

<style>
    .room-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.85rem}
    .room-card{display:flex;flex-direction:column;align-items:flex-start;gap:.15rem;text-align:left;padding:1rem 1.1rem;background:var(--card);border:1.5px solid var(--line);border-radius:var(--radius);cursor:pointer;font:inherit;color:var(--ink);transition:transform .16s var(--ease),box-shadow .16s,border-color .16s,background .16s}
    .room-card:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
    .room-card:focus-visible{outline:none;box-shadow:0 0 0 4px var(--brand-ring)}
    .room-card.on{border-color:var(--brand);background:var(--brand-light);box-shadow:0 0 0 3px var(--brand-ring)}
    .rc-kicker{font-size:.7rem;text-transform:uppercase;letter-spacing:.07em;color:var(--ink-3);font-weight:700;min-height:1em}
    .rc-name{font-family:var(--font-display);font-weight:700;font-size:1.08rem;line-height:1.25}
    .rc-stat{font-size:.82rem;color:var(--ink-2);margin-top:.35rem}
    .rc-stat b{color:var(--ink)}
    .rc-bar{display:flex;gap:2px;width:100%;height:6px;border-radius:99px;overflow:hidden;margin-top:.55rem;background:var(--line-2)}
    .rc-bar i{display:block;height:100%}
    .rc-bar .s-available{background:var(--ok)}
    .rc-bar .s-almost{background:var(--warn)}
    .rc-bar .s-booked{background:var(--book)}
    .rc-bar .s-in_use{background:var(--busy)}
    .room-hint{margin:1rem 0 0;color:var(--ink-3);font-size:.92rem;text-align:center}
    .room-picker + .zone{margin-top:1.6rem}
    @media (max-width:520px){
        .room-picker{grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}
        .room-card{padding:.8rem .85rem}
        .rc-name{font-size:.98rem}
    }
</style>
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
