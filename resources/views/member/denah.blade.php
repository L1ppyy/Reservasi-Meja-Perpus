@extends('layouts.app')
@section('title', 'Denah Meja')
@section('content')
<div class="page-head anim-in">
    <div>
        <h1>Denah &amp; status meja</h1>
        <span class="muted">Pilih ruangan, lalu ketuk meja untuk memesan. Diperbarui otomatis setiap 10 detik.</span>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('bookings.create') }}"><x-icon name="plus" :size="16"/>Booking meja</a>
    </div>
</div>

@include('partials.penalty-banner')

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
    /* ===== Pilih ruangan: kartu ===== */
    .room-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:1rem}
    .room-card{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:.1rem;text-align:left;padding:1.15rem 1.15rem 1rem;border:1.5px solid var(--line);border-radius:var(--radius-lg);cursor:pointer;font:inherit;color:var(--ink);overflow:hidden;
        background:radial-gradient(120% 90% at 100% 0%,var(--brand-light) 0%,rgba(236,234,254,0) 55%),var(--card);
        transition:transform .2s var(--ease),box-shadow .2s var(--ease),border-color .2s}
    .room-card::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:linear-gradient(90deg,var(--brand),#7a5cff)}
    .room-card:hover{transform:translateY(-4px);box-shadow:var(--shadow-lg);border-color:var(--brand)}
    .room-card:focus-visible{outline:none;box-shadow:0 0 0 4px var(--brand-ring)}
    .rc-top{display:flex;width:100%;justify-content:space-between;align-items:flex-start;margin-bottom:.7rem}
    .rc-ico{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--brand),#7a5cff);box-shadow:0 8px 16px -6px rgba(47,43,219,.55)}
    .rc-badge{font-size:.72rem;font-weight:700;padding:.28rem .65rem;border-radius:99px;border:1px solid}
    .lv-ok .rc-badge{background:var(--ok-soft);color:#0d6b33;border-color:var(--ok-line)}
    .lv-few .rc-badge{background:var(--warn-soft);color:#8a5600;border-color:var(--warn-line)}
    .lv-full .rc-badge{background:var(--busy-soft);color:#9c1f1f;border-color:var(--busy-line)}
    .rc-kicker{font-size:.7rem;text-transform:uppercase;letter-spacing:.08em;color:var(--ink-3);font-weight:700;min-height:1em}
    .rc-name{font-family:var(--font-display);font-weight:700;font-size:1.28rem;line-height:1.2;letter-spacing:-.01em}
    .rc-free{display:flex;align-items:center;gap:.6rem;margin-top:.8rem}
    .rc-free b{font-family:var(--font-display);font-size:2.4rem;line-height:1;font-weight:800;letter-spacing:-.03em}
    .lv-ok .rc-free b{color:var(--ok)} .lv-few .rc-free b{color:var(--warn)} .lv-full .rc-free b{color:var(--busy)}
    .rc-free em{font-style:normal;font-size:.86rem;font-weight:600;line-height:1.25}
    .rc-free small{display:block;color:var(--ink-3);font-weight:500;font-size:.78rem}
    .rc-dots{display:flex;flex-wrap:wrap;gap:3px;margin-top:.9rem}
    .rc-dots i{width:10px;height:10px;border-radius:3px;background:var(--line)}
    .rc-dots .s-available{background:var(--ok)} .rc-dots .s-almost{background:var(--warn)}
    .rc-dots .s-booked{background:var(--book)} .rc-dots .s-in_use{background:var(--busy)}
    .rc-go{display:inline-flex;align-items:center;gap:.4rem;margin-top:auto;padding-top:1rem;font-size:.85rem;font-weight:700;color:var(--brand-2)}
    .rc-go svg{transition:transform .2s var(--ease)}
    .room-card:hover .rc-go svg{transform:translateX(4px)}

    /* ===== Setelah memilih: bar ringkas yang menempel di bawah navbar ===== */
    .room-bar{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:.6rem;margin:0 -.25rem;padding:.6rem .25rem;background:linear-gradient(var(--bg) 78%,rgba(245,246,251,0))}
    .room-all{flex:none;display:inline-flex;align-items:center;gap:.4rem;padding:.5rem .8rem;border-radius:99px;border:1.5px solid var(--line);background:#fff;font:inherit;font-weight:700;font-size:.82rem;color:var(--ink-2);cursor:pointer;transition:border-color .15s,color .15s}
    .room-all:hover{border-color:var(--brand);color:var(--brand-2)}
    .room-chips{display:flex;gap:.45rem;overflow-x:auto;scrollbar-width:none;padding:.2rem .15rem}
    .room-chips::-webkit-scrollbar{display:none}
    .room-chip{flex:none;display:inline-flex;align-items:center;gap:.5rem;padding:.42rem .5rem .42rem .8rem;border-radius:99px;border:1.5px solid var(--line);background:#fff;font:inherit;font-weight:600;font-size:.86rem;color:var(--ink-2);white-space:nowrap;cursor:pointer;transition:background .15s,border-color .15s,color .15s,box-shadow .15s}
    .room-chip:hover{border-color:var(--ink-3)}
    .room-chip:focus-visible,.room-all:focus-visible{outline:none;box-shadow:0 0 0 4px var(--brand-ring)}
    .room-chip.on{background:linear-gradient(135deg,var(--brand),#6d4aff);border-color:transparent;color:#fff;box-shadow:0 8px 16px -8px rgba(47,43,219,.7)}
    .ch-free{min-width:1.5rem;height:1.5rem;padding:0 .35rem;border-radius:99px;display:grid;place-items:center;font-size:.76rem;font-weight:800}
    .ch-free.lv-ok{background:var(--ok-soft);color:#0d6b33}
    .ch-free.lv-few{background:var(--warn-soft);color:#8a5600}
    .ch-free.lv-full{background:var(--busy-soft);color:#9c1f1f}
    .room-chip.on .ch-free{background:rgba(255,255,255,.24);color:#fff}
    .room-bar + .zone{margin-top:.5rem}
    .zone .count{white-space:nowrap}

    @media (max-width:640px){
        .room-all span{display:none}
        .room-all{padding:.55rem}
    }
    @media (max-width:520px){
        .room-picker{grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
        .room-card{padding:.9rem .85rem .8rem;border-radius:var(--radius)}
        .rc-ico{width:38px;height:38px;border-radius:12px}
        .rc-badge{font-size:.66rem;padding:.2rem .5rem}
        .rc-name{font-size:1.05rem}
        .rc-free{margin-top:.6rem;gap:.45rem}
        .rc-free b{font-size:1.9rem}
        .rc-free em{font-size:.78rem}
        .rc-dots i{width:8px;height:8px}
        .rc-go{display:none}
        .desk-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}   /* HP: meja dua kolom agar tidak sepanjang itu */
    }
    @media (prefers-reduced-motion:reduce){
        .room-card,.rc-go svg{transition:none}
        .room-card:hover{transform:none}
    }
</style>
@endsection

@push('scripts')
<script type="module">
window.initBoard({
    el: document.getElementById('board'),
    url: @json(url('/api/desks/status')),
    bookUrl: @json(route('bookings.create')),
    interval: 10000,
    initial: @json($payload)
});
</script>
@endpush
