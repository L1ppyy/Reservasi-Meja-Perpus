@extends('layouts.app')
@section('title', 'Riwayat Booking')
@section('content')
<div class="page-head anim-in">
    <div><h1>Riwayat booking</h1><span class="muted">Semua booking Anda sebelumnya.</span></div>
    <div class="actions"><a class="btn" href="{{ route('bookings.create') }}"><x-icon name="plus" :size="16"/>Booking meja</a></div>
</div>

<form method="GET" class="card no-print anim-in">
    <div class="row">
        <div>
            <label for="status">Filter status</label>
            <select id="status" name="status" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach(\App\Models\Booking::LABELS as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
    </div>
</form>

<div class="card table-wrap booking-history-wrap anim-in">
    <table class="booking-history-table">
        <thead>
            <tr>
                <th>Kode</th><th>Meja</th><th>Tujuan</th><th>Tanggal</th>
                <th>Mulai</th><th>Selesai</th><th>Status</th><th></th>
            </tr>
        </thead>
        <tbody>
            @forelse($bookings as $b)
            <tr>
                <td class="num" data-label="Kode">{{ $b->code }}</td>
                <td data-label="Meja"><strong>{{ $b->desk->code }}</strong></td>
                <td data-label="Tujuan">
                    {{ $b->purpose_label }}
                    @if($b->purpose === 'lainnya' && $b->purpose_detail)
                        <br><small class="muted">{{ $b->purpose_detail }}</small>
                    @endif
                </td>
                <td data-label="Tanggal">{{ $b->start_at->format('d/m/Y') }}</td>
                <td data-label="Mulai">{{ $b->start_at->format('H:i') }}</td>
                <td data-label="Selesai">
                    {{ $b->end_at->format('H:i') }}
                    @if($b->extended_minutes)
                        <small class="muted">(+{{ $b->extended_minutes }} mnt)</small>
                    @endif
                </td>
                <td data-label="Status"><span class="badge badge-{{ $b->status }}">{{ $b->status_label }}</span></td>
                <td data-label="Aksi"><a class="btn sm ghost" href="{{ route('bookings.show', $b) }}">Detail</a></td>
            </tr>
            @empty
            <tr>
                <td colspan="8">
                    <div class="empty"><x-icon name="calendar" :size="30"/><p>Belum ada booking.</p></div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination-wrap">{{ $bookings->links() }}</div>
</div>
@endsection
