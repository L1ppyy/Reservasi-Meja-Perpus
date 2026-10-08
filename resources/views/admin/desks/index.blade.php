@extends('layouts.app')
@section('title', 'Kelola Meja')
@section('content')
<div class="page-head anim-in">
    <div><h1>Kelola meja</h1><span class="muted">Tambah, ubah, nonaktifkan meja dan cetak QR Code.</span></div>
    <div class="actions">
        <a class="btn ghost" href="{{ route('admin.desks.qr-all') }}" target="_blank"><x-icon name="print" :size="16"/>QR semua meja</a>
        <a class="btn" href="{{ route('admin.desks.create') }}"><x-icon name="plus" :size="16"/>Tambah meja</a>
    </div>
</div>

<div class="card table-wrap anim-in">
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
            <a class="btn sm ghost" href="{{ route('admin.desks.edit', $d) }}"><x-icon name="edit" :size="14"/>Edit</a>
            <a class="btn sm ghost" href="{{ route('admin.desks.qr', $d) }}" target="_blank"><x-icon name="qr" :size="14"/>QR</a>
            @unless($d->is_active)
            <form class="inline" method="POST" action="{{ route('admin.desks.toggle', $d) }}">
                @csrf
                <button class="btn sm">Aktifkan</button>
            </form>
            @else
            <form class="inline" method="POST" action="{{ route('admin.desks.toggle', $d) }}"
                  onsubmit="return confirm('Nonaktifkan sementara meja ini? Meja tetap ada di daftar dan bisa diaktifkan lagi kapan saja. Booking mendatang di meja ini akan dibatalkan.')">
                @csrf
                <button class="btn sm ghost">Nonaktifkan</button>
            </form>
            @endunless
            <form class="inline" method="POST" action="{{ route('admin.desks.destroy', $d) }}"
                  onsubmit="return confirm('Hapus meja {{ $d->code }} secara permanen? Meja akan hilang dari semua daftar. Riwayat booking meja ini tetap tersimpan untuk laporan. Tindakan ini tidak bisa dibatalkan dari halaman ini.')">
                @csrf @method('DELETE')
                <button class="btn sm danger"><x-icon name="x" :size="14"/>Hapus</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>
</div>
@endsection
