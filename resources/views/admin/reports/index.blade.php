@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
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

<div class="grid-2 stagger">
    <section class="card">
        <h2>Meja paling sering digunakan</h2>
        @php($maxDesk = max(1, (int) $topDesks->max('total')))
        @forelse($topDesks as $t)
            <div class="bar-row" style="grid-template-columns:90px 1fr 120px">
                <span><strong>{{ $t->code }}</strong></span>
                <div class="bar"><i style="width: {{ round($t->total / $maxDesk * 100) }}%"></i></div>
                <span class="num muted">{{ $t->total }}× · {{ round($t->minutes / 60, 1) }}j</span>
            </div>
        @empty
            <div class="empty"><x-icon name="desks" :size="28"/><p>Belum ada data pemakaian pada periode ini.</p></div>
        @endforelse
    </section>

    <section class="card">
        <h2>Jam paling ramai <small class="muted">(berdasarkan jam mulai booking)</small></h2>
        @php($maxHour = max(1, max($busiest ?: [0])))
        @foreach($busiest as $h => $n)
            <div class="bar-row">
                <span class="num">{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00</span>
                <div class="bar"><i style="width: {{ round($n / $maxHour * 100) }}%"></i></div>
                <span class="num muted">{{ $n }}</span>
            </div>
        @endforeach
    </section>
</div>


<div class="grid-2 stagger">
    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1rem">
            <div>
                <h2>Tujuan penggunaan paling sering</h2>
                <p class="muted" style="margin:.25rem 0 0">Berdasarkan booking yang valid pada periode ini.</p>
            </div>
            @if($purposeTotal > 0)
                <span class="badge" style="white-space:nowrap">{{ $purposeTotal }} booking</span>
            @endif
        </div>
        @php($maxPurpose = max(1, (int) $purposeStats->max('total')))
        @forelse($purposeStats as $p)
            <div class="bar-row" style="grid-template-columns:minmax(180px, 1.2fr) 1fr 90px">
                <span title="{{ $p->label }}"><strong>{{ $p->label }}</strong></span>
                <div class="bar"><i style="width: {{ round($p->total / $maxPurpose * 100) }}%"></i></div>
                <span class="num muted" style="text-align:right">{{ $p->total }}×</span>
            </div>
        @empty
            <div class="empty"><x-icon name="activity" :size="28"/><p>Belum ada data tujuan penggunaan pada periode ini.</p></div>
        @endforelse
    </section>

    <section class="card">
        <h2>Ringkasan tujuan</h2>
        @forelse($purposeStats as $p)
            @php($percent = $purposeTotal > 0 ? round($p->total / $purposeTotal * 100, 1) : 0)
            <div style="display:flex;justify-content:space-between;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--border, #e5e7eb)">
                <span>{{ $p->label }}</span>
                <strong>{{ $percent }}%</strong>
            </div>
        @empty
            <div class="empty"><p>Belum ada data.</p></div>
        @endforelse
    </section>
</div>

@endsection
