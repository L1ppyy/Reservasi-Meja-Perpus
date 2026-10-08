@extends('layouts.app')
@section('title', 'Kelola Booking')
@section('content')
<div class="page-head anim-in"><div><h1>Kelola booking</h1><span class="muted">Lihat, filter, dan batalkan booking bila perlu.</span></div></div>

<form method="GET" class="card anim-in">
    <div class="row">
        <div><label for="date">Tanggal <small class="muted">(kosongkan = semua)</small></label>
            <input id="date" type="date" name="date" value="{{ $date }}"></div>
        <div><label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua</option>
                @foreach(\App\Models\Booking::LABELS as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select></div>
        <div><label for="q">Cari</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="kode, meja, nama, ID anggota"></div>
        <button class="btn"><x-icon name="search" :size="16"/>Terapkan</button>
    </div>
</form>

<div class="card table-wrap anim-in">
<table>
    <tr><th>Kode</th><th>Meja</th><th>Pengunjung</th><th>Tujuan</th><th>Tanggal</th><th>Waktu</th><th>Status</th><th></th></tr>
    @forelse($bookings as $b)
    <tr>
        <td class="num">{{ $b->code }}</td>
        <td><strong>{{ $b->desk->code }}</strong></td>
        <td>{{ $b->user->name }}<br><small class="muted">{{ $b->user->member_id ?: $b->user->email }}</small></td>
        <td>{{ $b->purpose_label }}@if($b->purpose === 'lainnya' && $b->purpose_detail)<br><small class="muted">{{ $b->purpose_detail }}</small>@endif</td>
        <td>{{ $b->start_at->format('d/m/Y') }}</td>
        <td class="num">{{ $b->start_at->format('H:i') }}–{{ $b->end_at->format('H:i') }}</td>
        <td><span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span>
            @if($b->cancel_reason)<br><small class="muted">{{ $b->cancel_reason }}</small>@endif</td>
        <td>
            @if(in_array($b->status, ['booked', 'active']))
            <form class="inline" method="POST" action="{{ route('admin.bookings.cancel', $b) }}"
                  onsubmit="const r = prompt('Alasan pembatalan (opsional):', 'Dibatalkan admin'); if (r === null) return false; this.reason.value = r; return true;">
                @csrf<input type="hidden" name="reason">
                <button class="btn sm danger">Batalkan</button>
            </form>
            @endif
        </td>
    </tr>
    @empty
    <tr><td colspan="8"><div class="empty"><x-icon name="list" :size="28"/><p>Tidak ada data.</p></div></td></tr>
    @endforelse
</table>
<div class="pagination-wrap">{{ $bookings->links() }}</div>
</div>
@endsection
