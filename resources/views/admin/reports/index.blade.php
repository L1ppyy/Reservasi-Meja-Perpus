@extends('layouts.app')
@section('title', 'Laporan')
@section('content')

<style>
.report-charts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
.report-card { min-width:0; }
.report-subtitle { color:var(--muted,#667085); font-size:.86rem; margin:.25rem 0 1rem; }
/* Kolom vertikal untuk meja */
.desk-columns { display:flex; align-items:stretch; gap:.8rem; min-height:190px; padding:1rem .25rem .1rem; overflow-x:auto; }
.desk-column { flex:1 0 42px; min-width:42px; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:.45rem; }
.desk-column-value { font-size:.78rem; font-weight:700; }
.desk-column-track { height:118px; width:min(34px,100%); display:flex; align-items:flex-end; background:var(--border,#edf0f7); border-radius:10px 10px 5px 5px; overflow:hidden; }
.desk-column-fill { display:block; width:100%; min-height:3px; border-radius:10px 10px 4px 4px; background:linear-gradient(180deg,#818cf8,#4338ca); }
.desk-column-label { font-size:.76rem; color:var(--muted,#667085); font-weight:600; white-space:nowrap; }
/* Grafik garis jam ramai */
.hour-chart { width:100%; display:block; overflow:visible; margin-top:.35rem; }
.hour-grid { stroke:var(--border,#e5e7eb); stroke-dasharray:4 5; stroke-width:1; }
.hour-area { fill:rgba(99,102,241,.13); }
.hour-line { fill:none; stroke:#4f46e5; stroke-width:3; stroke-linecap:round; stroke-linejoin:round; }
.hour-dot { fill:#fff; stroke:#4f46e5; stroke-width:2.5; }
.hour-labels { display:flex; justify-content:space-between; gap:.4rem; color:var(--muted,#667085); font-size:.72rem; margin-top:.35rem; }
.hour-peak { display:flex; align-items:center; gap:.5rem; margin-top:.9rem; font-size:.85rem; }
.hour-peak strong { color:#4338ca; }
/* Donut tujuan */
.purpose-layout { display:flex; align-items:center; justify-content:center; gap:1.5rem; min-height:220px; }
.purpose-donut { flex:0 0 158px; width:158px; height:158px; border-radius:50%; position:relative; display:grid; place-items:center; }
.purpose-donut::after { content:""; position:absolute; inset:27px; border-radius:50%; background:var(--card,#fff); }
.purpose-donut-center { position:relative; z-index:1; text-align:center; }
.purpose-donut-center strong { display:block; font-size:1.55rem; line-height:1.2; }
.purpose-donut-center span { font-size:.72rem; color:var(--muted,#667085); }
.purpose-legend { flex:1; min-width:0; display:grid; gap:.7rem; }
.purpose-legend-item { display:grid; grid-template-columns:10px minmax(0,1fr) auto; gap:.55rem; align-items:center; font-size:.82rem; }
.purpose-swatch { width:10px; height:10px; border-radius:3px; }
.purpose-label { overflow-wrap:anywhere; }
.purpose-percent { font-weight:700; white-space:nowrap; }
/* Pengguna: chart kolom + kartu, tidak ada tabel melebar */
.user-chart { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.8rem .55rem; margin:1.1rem 0 1.35rem; }
.user-chart-item { min-width:0; display:flex; flex-direction:column; align-items:center; gap:.35rem; }
.user-chart-number { font-size:.78rem; font-weight:700; }
.user-chart-track { height:82px; width:100%; max-width:44px; display:flex; align-items:flex-end; justify-content:center; background:var(--border,#edf0f7); border-radius:8px 8px 4px 4px; overflow:hidden; }
.user-chart-fill { width:100%; min-height:3px; border-radius:8px 8px 4px 4px; background:linear-gradient(180deg,#818cf8,#4338ca); }
.user-chart-label { width:100%; text-align:center; font-size:.72rem; color:var(--muted,#667085); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.user-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.7rem; }
.user-detail { min-width:0; border:1px solid var(--border,#e5e7eb); border-radius:12px; padding:.8rem; }
.user-detail-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.5rem; margin-bottom:.7rem; }
.user-detail-name { font-weight:700; overflow-wrap:anywhere; }
.user-detail-total { flex:0 0 auto; color:#4338ca; background:#eef2ff; border-radius:8px; padding:.25rem .45rem; font-size:.75rem; font-weight:700; }
.user-detail-meta { display:grid; gap:.5rem; font-size:.81rem; }
.user-detail-meta span { color:var(--muted,#667085); display:block; font-size:.72rem; margin-bottom:.1rem; }
.user-detail-meta strong { display:block; overflow-wrap:anywhere; }
.report-note { font-size:.77rem; margin:.85rem 0 0; }
@media(max-width:900px){ .report-charts{grid-template-columns:minmax(0,1fr);} .purpose-layout{justify-content:flex-start;} }
@media(max-width:560px){ .user-chart{grid-template-columns:repeat(5,minmax(0,1fr));gap:.5rem .3rem;} .user-detail-grid{grid-template-columns:minmax(0,1fr);} .purpose-layout{gap:1rem;} .purpose-donut{flex-basis:128px;width:128px;height:128px;} .purpose-donut::after{inset:23px;} }
@media print { .report-charts{grid-template-columns:repeat(2,minmax(0,1fr));} .user-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr));} .desk-columns{overflow:visible;} }
</style>

<div class="page-head anim-in">
    <div><h1>Laporan penggunaan meja</h1>
    <span class="muted">Periode {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</span></div>
    <div class="actions no-print">
        <a class="btn ghost" href="{{ route('admin.reports.export', request()->only('from', 'to')) }}"><x-icon name="download" :size="16"/>Export Excel (CSV)</a>
        <button class="btn" onclick="window.print()"><x-icon name="print" :size="16"/>Cetak / Simpan PDF</button>
    </div>
</div>

<form method="GET" class="card no-print anim-in">
    <div class="row">
        <div><label for="from">Dari</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}"></div>
        <div><label for="to">Sampai</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}"></div>
        <button class="btn">Tampilkan</button>
    </div>
</form>

<div class="stats stagger">
    <div class="stat"><div class="top"><span class="ico-wrap"><x-icon name="calendar" :size="17"/></span></div><b>{{ $totalBookings }}</b><span>Jumlah booking</span></div>
    <div class="stat s-busy"><div class="top"><span class="ico-wrap"><x-icon name="activity" :size="17"/></span></div><b>{{ $sessions }}</b><span>Jumlah penggunaan meja</span></div>
    <div class="stat s-ok"><div class="top"><span class="ico-wrap"><x-icon name="clock" :size="17"/></span></div><b>{{ number_format($usedMinutes / 60, 1, ',', '.') }}</b><span>Total jam pemakaian</span></div>
    <div class="stat s-warn"><div class="top"><span class="ico-wrap"><x-icon name="alert" :size="17"/></span></div><b>{{ $byStatus['no_show'] ?? 0 }}</b><span>Tidak hadir</span></div>
    <div class="stat s-book"><div class="top"><span class="ico-wrap"><x-icon name="x" :size="17"/></span></div><b>{{ $byStatus['cancelled'] ?? 0 }}</b><span>Dibatalkan</span></div>
</div>

<div class="report-charts stagger">
    <section class="card report-card">
        <h2>Meja paling sering digunakan</h2>
        <p class="report-subtitle">Jumlah booking valid dan total jam pemakaian per meja.</p>
        @php($maxDesk = max(1, (int) $topDesks->max('total')))
        @if($topDesks->isNotEmpty())
            <div class="desk-columns" role="img" aria-label="Grafik kolom meja yang paling sering digunakan">
                @foreach($topDesks as $t)
                    <div class="desk-column" title="{{ $t->code }}: {{ $t->total }} booking, {{ round($t->minutes / 60, 1) }} jam">
                        <span class="desk-column-value">{{ $t->total }}</span>
                        <div class="desk-column-track"><i class="desk-column-fill" style="height:{{ max(3, round($t->total / $maxDesk * 100)) }}%"></i></div>
                        <span class="desk-column-label">{{ $t->code }}</span>
                    </div>
                @endforeach
            </div>
            <p class="muted report-note">Angka di atas kolom menunjukkan jumlah booking. Arahkan kursor ke kolom untuk melihat durasi pemakaian.</p>
        @else
            <div class="empty"><x-icon name="desks" :size="28"/><p>Belum ada data pemakaian pada periode ini.</p></div>
        @endif
    </section>

    <section class="card report-card">
        <h2>Jam paling ramai</h2>
        <p class="report-subtitle">Jumlah booking menurut jam mulai.</p>
        @php($maxHour = max(1, max($busiest ?: [0])))
        @php($hourCount = count($busiest))
        @if($hourCount > 0)
            <svg class="hour-chart" viewBox="0 0 520 190" role="img" aria-label="Grafik garis kepadatan booking berdasarkan jam">
                @foreach([0, .25, .5, .75, 1] as $grid)
                    <line class="hour-grid" x1="30" y1="{{ 145 - (120 * $grid) }}" x2="505" y2="{{ 145 - (120 * $grid) }}" />
                @endforeach
                @php($points = [])
                @foreach($busiest as $h => $n)
                    @php($x = $hourCount > 1 ? 30 + ($loop->index / ($hourCount - 1) * 475) : 267.5)
                    @php($y = 145 - ($n / $maxHour * 120))
                    @php($points[] = round($x, 2).','.round($y, 2))
                @endforeach
                <polygon class="hour-area" points="30,145 {{ implode(' ', $points) }} 505,145" />
                <polyline class="hour-line" points="{{ implode(' ', $points) }}" />
                @foreach($busiest as $h => $n)
                    @php($x = $hourCount > 1 ? 30 + ($loop->index / ($hourCount - 1) * 475) : 267.5)
                    @php($y = 145 - ($n / $maxHour * 120))
                    <circle class="hour-dot" cx="{{ round($x, 2) }}" cy="{{ round($y, 2) }}" r="4"><title>{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00 — {{ $n }} booking</title></circle>
                @endforeach
            </svg>
            <div class="hour-labels"><span>{{ str_pad(array_key_first($busiest), 2, '0', STR_PAD_LEFT) }}:00</span><span>Tiap titik = satu jam</span><span>{{ str_pad(array_key_last($busiest), 2, '0', STR_PAD_LEFT) }}:00</span></div>
            @php($peakHour = collect($busiest)->sortDesc()->keys()->first())
            <div class="hour-peak"><span class="badge">Jam tersibuk</span><strong>{{ str_pad($peakHour, 2, '0', STR_PAD_LEFT) }}:00</strong><span class="muted">{{ $busiest[$peakHour] }} booking</span></div>
        @endif
    </section>

    <section class="card report-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:.5rem">
            <div><h2>Tujuan penggunaan paling sering</h2><p class="report-subtitle">Proporsi booking valid berdasarkan tujuan.</p></div>
            @if($purposeTotal > 0)<span class="badge" style="white-space:nowrap">{{ $purposeTotal }} booking</span>@endif
        </div>
        @if($purposeStats->isNotEmpty())
            @php($palette = ['#4f46e5','#0ea5e9','#10b981','#f59e0b','#ec4899','#8b5cf6','#64748b'])
            @php($gradientParts = [])
            @php($legendParts = [])
            @php($cursor = 0)
            @foreach($purposeStats as $index => $p)
                @php($percent = $purposeTotal > 0 ? ($p->total / $purposeTotal * 100) : 0)
                @php($nextCursor = $cursor + $percent)
                @php($segmentColor = $palette[$index % count($palette)])
                @php($gradientParts[] = $segmentColor.' '.$cursor.'% '.$nextCursor.'%')
                @php($legendParts[] = ['label' => $p->label, 'total' => $p->total, 'percent' => round($percent), 'color' => $segmentColor])
                @php($cursor = $nextCursor)
            @endforeach
            <div class="purpose-layout">
                <div class="purpose-donut" style="background:conic-gradient({{ implode(', ', $gradientParts) }})" role="img" aria-label="Diagram donat proporsi tujuan penggunaan">
                    <div class="purpose-donut-center"><strong>{{ $purposeTotal }}</strong><span>booking</span></div>
                </div>
                <div class="purpose-legend">
                    @foreach($legendParts as $item)
                        <div class="purpose-legend-item"><i class="purpose-swatch" style="background:{{ $item['color'] }}"></i><span class="purpose-label">{{ $item['label'] }}</span><strong class="purpose-percent">{{ $item['percent'] }}%</strong></div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="empty"><x-icon name="activity" :size="28"/><p>Belum ada data tujuan penggunaan pada periode ini.</p></div>
        @endif
    </section>

    <section class="card report-card user-analytics-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:.25rem">
            <div><h2>Statistik penggunaan meja per pengguna</h2><p class="report-subtitle">10 pengguna teratas berdasarkan booking valid pada periode ini.</p></div>
            <span class="badge" style="white-space:nowrap">{{ $userBookingStats->count() }} pengguna</span>
        </div>
        @if($userBookingStats->isNotEmpty())
            <div class="user-chart" role="img" aria-label="Grafik kolom total booking per pengguna">
                @foreach($userBookingStats as $u)
                    <div class="user-chart-item" title="{{ $u->user_name }}: {{ $u->total_bookings }} booking">
                        <strong class="user-chart-number">{{ $u->total_bookings }}</strong>
                        <div class="user-chart-track"><i class="user-chart-fill" style="height:{{ max(3, round($u->total_bookings / $maxUserBookings * 100)) }}%"></i></div>
                        <span class="user-chart-label">{{ \Illuminate\Support\Str::limit($u->user_name, 10, '') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="user-detail-grid">
                @foreach($userBookingStats as $u)
                    <article class="user-detail">
                        <div class="user-detail-head">
                            <div class="user-detail-name">{{ $u->user_name }} @if(!empty($u->member_id))<small class="muted">· {{ $u->member_id }}</small>@endif</div>
                            <span class="user-detail-total">{{ $u->total_bookings }} booking</span>
                        </div>
                        <div class="user-detail-meta">
                            <div><span>Meja favorit</span><strong>{{ $u->favorite_desk }}</strong></div>
                            <div><span>Tujuan terbanyak</span><strong>{{ $u->top_purpose }}</strong></div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="muted report-note">Booking dibatalkan dan tidak hadir tidak dihitung. Grafik menunjukkan jumlah booking valid per pengguna.</p>
        @else
            <div class="empty"><x-icon name="activity" :size="28"/><p>Belum ada aktivitas booking yang valid pada periode ini.</p></div>
        @endif
    </section>
</div>
@endsection
