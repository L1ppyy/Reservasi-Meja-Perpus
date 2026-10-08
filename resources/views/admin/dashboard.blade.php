@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="page-head anim-in">
    <div><h1>Dashboard</h1><span class="muted">{{ now()->translatedFormat('l, d F Y') }} · ringkasan penggunaan meja hari ini</span></div>
    <div class="actions"><a class="btn" href="{{ route('admin.monitoring') }}"><x-icon name="activity" :size="16"/>Monitoring realtime</a></div>
</div>

<div class="stats stagger">
    <div class="stat"><div class="top"><span class="ico-wrap"><x-icon name="desks" :size="17"/></span></div><b>{{ $stats['total'] }}</b><span>Total meja aktif</span></div>
    <div class="stat s-busy"><div class="top"><span class="ico-wrap"><x-icon name="clock" :size="17"/></span></div><b>{{ $stats['in_use'] }}</b><span>Sedang digunakan</span></div>
    <div class="stat s-ok"><div class="top"><span class="ico-wrap"><x-icon name="check" :size="17"/></span></div><b>{{ $stats['available'] }}</b><span>Tersedia</span></div>
    <div class="stat s-book"><div class="top"><span class="ico-wrap"><x-icon name="calendar" :size="17"/></span></div><b>{{ $stats['booked'] }}</b><span>Sudah dibooking</span></div>
    <div class="stat s-warn"><div class="top"><span class="ico-wrap"><x-icon name="list" :size="17"/></span></div><b>{{ $stats['today'] }}</b><span>Booking hari ini</span></div>
</div>

<div class="grid-2 stagger">
    <section class="card">
        <h2>Penggunaan meja hari ini</h2>
        @php($max = max(1, (int) $usage->max('minutes')))
        @forelse($usage as $u)
            <div class="bar-row">
                <span><strong>{{ $u['code'] }}</strong></span>
                <div class="bar"><i style="width: {{ round($u['minutes'] / $max * 100) }}%"></i></div>
                <span class="num muted">{{ $u['minutes'] }}m</span>
            </div>
        @empty
            <div class="empty"><x-icon name="chart" :size="28"/><p>Belum ada meja yang dipakai hari ini.</p></div>
        @endforelse
    </section>

    <section class="card">
        <h2>Booking berjalan &amp; mendatang hari ini</h2>
        <div class="table-wrap"><table>
            <tr><th>Meja</th><th>Pengunjung</th><th>Waktu</th><th>Status</th></tr>
            @forelse($upcoming as $b)
                <tr>
                    <td><strong>{{ $b->desk->code }}</strong></td>
                    <td>{{ $b->user->name }}</td>
                    <td class="num">{{ $b->start_at->format('H:i') }}–{{ $b->end_at->format('H:i') }}</td>
                    <td><span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="empty"><p>Tidak ada booking hari ini.</p></div></td></tr>
            @endforelse
        </table></div>
    </section>
</div>
@endsection
