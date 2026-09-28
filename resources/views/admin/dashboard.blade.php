@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
<div class="page-head">
    <div><h1>Dashboard</h1><span class="muted">{{ now()->format('d/m/Y') }} · ringkasan penggunaan meja hari ini</span></div>
    <a class="btn" href="{{ route('admin.monitoring') }}">Buka Monitoring Realtime</a>
</div>

<div class="stats">
    <div class="stat"><b>{{ $stats['total'] }}</b><span>Total meja aktif</span></div>
    <div class="stat s-busy"><b>{{ $stats['in_use'] }}</b><span>Sedang digunakan</span></div>
    <div class="stat s-ok"><b>{{ $stats['available'] }}</b><span>Tersedia</span></div>
    <div class="stat s-book"><b>{{ $stats['booked'] }}</b><span>Sudah dibooking</span></div>
    <div class="stat s-warn"><b>{{ $stats['today'] }}</b><span>Booking hari ini</span></div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Penggunaan meja hari ini</h2>
        @php($max = max(1, (int) $usage->max('minutes')))
        @forelse($usage as $u)
            <div class="bar-row">
                <span>{{ $u['code'] }}</span>
                <div class="bar"><i style="width: {{ round($u['minutes'] / $max * 100) }}%"></i></div>
                <span class="mono">{{ $u['minutes'] }}m</span>
            </div>
        @empty
            <p class="muted">Belum ada meja yang dipakai hari ini.</p>
        @endforelse
    </section>

    <section class="card">
        <h2>Booking berjalan & mendatang hari ini</h2>
        <div class="table-wrap"><table>
            <tr><th>Meja</th><th>Pengunjung</th><th>Waktu</th><th>Status</th></tr>
            @forelse($upcoming as $b)
                <tr>
                    <td><strong>{{ $b->desk->code }}</strong></td>
                    <td>{{ $b->user->name }}</td>
                    <td>{{ $b->start_at->format('H:i') }}–{{ $b->end_at->format('H:i') }}</td>
                    <td><span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Tidak ada.</td></tr>
            @endforelse
        </table></div>
    </section>
</div>
@endsection
