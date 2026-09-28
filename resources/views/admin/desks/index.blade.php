@extends('layouts.app')
@section('title', 'Kelola Meja')
@section('content')
<div class="page-head">
    <div><h1>Kelola Meja</h1><span class="muted">Tambah, ubah, nonaktifkan meja dan cetak QR Code.</span></div>
    <div>
        <a class="btn ghost" href="{{ route('admin.desks.qr-all') }}" target="_blank">🖨️ QR semua meja</a>
        <a class="btn" href="{{ route('admin.desks.create') }}">+ Tambah Meja</a>
    </div>
</div>

<div class="card table-wrap">
<table>
    <tr><th>Kode</th><th>Nama</th><th>Zona</th><th>Kapasitas</th><th>Status</th><th></th></tr>
    @foreach($desks as $d)
    <tr>
        <td><strong>{{ $d->code }}</strong></td>
        <td>{{ $d->name }}</td>
        <td>{{ $d->zone }}</td>
        <td>{{ $d->capacity }}</td>
        <td><span class="badge {{ $d->is_active ? 'badge-on' : 'badge-off' }}">{{ $d->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
        <td style="white-space:nowrap">
            <a class="btn sm ghost" href="{{ route('admin.desks.edit', $d) }}">Edit</a>
            <a class="btn sm ghost" href="{{ route('admin.desks.qr', $d) }}" target="_blank">QR Code</a>
            <form class="inline" method="POST" action="{{ route('admin.desks.toggle', $d) }}"
                  onsubmit="return confirm('{{ $d->is_active ? 'Nonaktifkan meja ini? Booking mendatang di meja ini akan dibatalkan.' : 'Aktifkan kembali meja ini?' }}')">
                @csrf
                <button class="btn sm {{ $d->is_active ? 'danger' : '' }}">{{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>
</div>
@endsection
