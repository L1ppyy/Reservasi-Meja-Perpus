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

<div class="card table-wrap admin-desks-wrap anim-in">
    <table class="admin-desks-table">
        <thead>
            <tr>
                <th>Kode</th><th>Nama</th><th>Zona</th>
                <th>Kapasitas</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($desks as $d)
            <tr>
                <td data-label="Kode"><strong>{{ $d->code }}</strong></td>
                <td data-label="Nama">{{ $d->name }}</td>
                <td data-label="Zona">{{ $d->zone }}</td>
                <td data-label="Kapasitas">{{ $d->capacity }}</td>
                <td data-label="Status">
                    <span class="badge {{ $d->is_active ? 'badge-on' : 'badge-off' }}">{{ $d->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </td>
                <td data-label="Aksi" class="desk-actions">
                    <a class="btn sm ghost" href="{{ route('admin.desks.edit', $d) }}"><x-icon name="edit" :size="14"/>Edit</a>
                    <a class="btn sm ghost" href="{{ route('admin.desks.qr', $d) }}" target="_blank"><x-icon name="qr" :size="14"/>QR</a>

                    @unless($d->is_active)
                    <form class="inline" method="POST" action="{{ route('admin.desks.toggle', $d) }}">
                        @csrf
                        <button class="btn sm" type="submit" data-processing-label="Mengaktifkan..."> Aktifkan</button>
                    </form>
                    @else
                    <form class="inline" method="POST" action="{{ route('admin.desks.toggle', $d) }}"
                          onsubmit="return confirm('Nonaktifkan sementara meja ini? Meja tetap ada di daftar dan bisa diaktifkan lagi kapan saja. Booking mendatang di meja ini akan dibatalkan.')">
                        @csrf
                        <button class="btn sm ghost" type="submit" data-processing-label="Menonaktifkan...">Nonaktifkan</button>
                    </form>
                    @endunless

                    <form class="inline" method="POST" action="{{ route('admin.desks.destroy', $d) }}"
                          onsubmit="return confirm('Hapus meja {{ $d->code }} secara permanen? Meja akan hilang dari semua daftar. Riwayat booking meja ini tetap tersimpan untuk laporan. Tindakan ini tidak bisa dibatalkan dari halaman ini.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn sm danger" type="submit" data-processing-label="Menghapus..."><x-icon name="x" :size="14"/>Hapus</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6">
                    <div class="empty"><x-icon name="armchair" :size="28"/><p>Belum ada meja.</p></div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
(function () {
    document.querySelectorAll('form').forEach(form => {
        const button = form.querySelector('[data-processing-label]');
        if (!button) return;

        let submitting = false;

        form.addEventListener('submit', function (event) {
            if (submitting) {
                event.preventDefault();
                return;
            }

            submitting = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = button.dataset.processingLabel;
        });
    });
})();
</script>
@endpush
@endsection