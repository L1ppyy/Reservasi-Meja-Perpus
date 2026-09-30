@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="page-head">
    <div><h1>Laporan Penggunaan Meja</h1>
    <span class="muted">Periode {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</span></div>
    <div class="no-print">
        <a class="btn ghost" href="{{ route('admin.reports.export', request()->only('from', 'to')) }}">⬇️ Export Excel (CSV)</a>
        <button class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button>
    </div>
</div>

<form method="GET" class="card no-print">
    <div class="row">
        <div><label for="from">Dari</label><input id="from" type="date" name="from" value="{{ $from->toDateString() }}"></div>
        <div><label for="to">Sampai</label><input id="to" type="date" name="to" value="{{ $to->toDateString() }}"></div>
        <button class="btn">Tampilkan</button>
    </div>
</form>

<div class="stats">
    <div class="stat"><b>{{ $totalBookings }}</b><span>Jumlah booking</span></div>
    <div class="stat s-busy"><b>{{ $sessions }}</b><span>Jumlah penggunaan meja (check-in)</span></div>
    <div class="stat s-ok"><b>{{ number_format($usedMinutes / 60, 1, ',', '.') }}</b><span>Total jam pemakaian</span></div>
    <div class="stat s-warn"><b>{{ $byStatus['no_show'] ?? 0 }}</b><span>Tidak hadir</span></div>
    <div class="stat s-book"><b>{{ $byStatus['cancelled'] ?? 0 }}</b><span>Dibatalkan</span></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Meja paling sering digunakan</h2>
        @php($maxDesk = max(1, (int) $topDesks->max('total')))
        @forelse($topDesks as $t)
            <div class="bar-row" style="grid-template-columns:90px 1fr 110px">
                <span><strong>{{ $t->code }}</strong></span>
                <div class="bar"><i style="width: {{ round($t->total / $maxDesk * 100) }}%"></i></div>
                <span class="mono">{{ $t->total }}× · {{ round($t->minutes / 60, 1) }} jam</span>
            </div>
        @empty
            <p class="muted">Belum ada data pemakaian pada periode ini.</p>
        @endforelse
    </section>

    <section class="card">
        <h2>Jam paling ramai <small class="muted">(berdasarkan jam mulai booking)</small></h2>
        @php($maxHour = max(1, max($busiest ?: [0])))
        @foreach($busiest as $h => $n)
            <div class="bar-row">
                <span class="mono">{{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00</span>
                <div class="bar"><i style="width: {{ round($n / $maxHour * 100) }}%"></i></div>
                <span class="mono">{{ $n }}</span>
            </div>
        @endforeach
    </section>

    <section class="card" style="margin-top:1rem">
        <h2>Tujuan penggunaan meja</h2>
        @php($maxPurpose = max(1, (int) $purposeCounts->max('total')))
        @forelse($purposeCounts as $p)
            <div class="bar-row" style="grid-template-columns:220px 1fr 60px">
                <span>{{ \App\Models\Booking::PURPOSES[$p->purpose] ?? $p->purpose }}</span>
                <div class="bar"><i style="width: {{ round($p->total / $maxPurpose * 100) }}%"></i></div>
                <span class="mono">{{ $p->total }}</span>
            </div>
        @empty
            <p class="muted">Belum ada data tujuan penggunaan pada periode ini.</p>
        @endforelse
    </section>
</div>
@endsection
