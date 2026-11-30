@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<div class="page-head anim-in">
    <div><h1>Kelola pengguna</h1><span class="muted">Akun yang dinonaktifkan tidak bisa login.</span></div>
</div>

<form method="GET" class="card anim-in">
    <div class="row">
        <div>
            <label for="q">Cari nama / email / ID anggota</label>
            <input id="q" name="q" value="{{ request('q') }}">
        </div>
        <button class="btn"><x-icon name="search" :size="16"/>Cari</button>
    </div>
</form>

<div class="card table-wrap admin-users-wrap anim-in">
    <table class="admin-users-table">
        <thead>
            <tr>
                <th>Nama</th><th>Email</th><th>ID Anggota</th><th>Booking</th>
                <th>Tidak hadir</th><th>Terdaftar</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $u)
            @php($pen = \App\Services\NoShowPolicy::status($u))
            <tr>
                <td data-label="Nama"><strong>{{ $u->name }}</strong></td>
                <td data-label="Email">{{ $u->email }}</td>
                <td data-label="ID Anggota">{{ $u->member_id ?: '—' }}</td>
                <td data-label="Booking">{{ $u->bookings_count }}</td>
                <td data-label="Tidak hadir">
                    @if($pen['blocked'])
                        <span class="badge badge-active">Diblokir s.d. {{ $pen['until']->format('d/m H:i') }}</span>
                    @elseif($pen['count'] > 0)
                        <span class="badge badge-no_show">{{ $pen['count'] }} / {{ $pen['threshold'] }} kali</span>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
                <td data-label="Terdaftar">{{ $u->created_at->format('d/m/Y') }}</td>
                <td data-label="Status">
                    <span class="badge {{ $u->is_active ? 'badge-on' : 'badge-off' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </td>
                <td data-label="Aksi" class="user-actions">
                    @if($pen['blocked'] || $pen['count'] > 0)
                    <form class="inline" method="POST" action="{{ route('admin.users.unblock', $u) }}"
                          onsubmit="return confirm('{{ $pen['blocked'] ? 'Buka blokir booking' : 'Reset catatan tidak hadir' }} untuk {{ addslashes($u->name) }}?')">
                        @csrf
                        <button class="btn sm ghost" type="submit" data-processing-label="Memproses...">{{ $pen['blocked'] ? 'Buka blokir' : 'Reset hitungan' }}</button>
                    </form>
                    @endif
                    <form class="inline" method="POST" action="{{ route('admin.users.toggle', $u) }}">
                        @csrf
                        <button class="btn sm {{ $u->is_active ? 'danger' : '' }}" type="submit" data-processing-label="Memproses...">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8">
                    <div class="empty"><x-icon name="users" :size="28"/><p>Belum ada pengguna.</p></div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination-wrap">{{ $users->links() }}</div>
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