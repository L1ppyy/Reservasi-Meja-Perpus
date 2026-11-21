@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<div class="page-head anim-in"><div><h1>Kelola pengguna</h1><span class="muted">Akun yang dinonaktifkan tidak bisa login.</span></div></div>

<form method="GET" class="card anim-in">
    <div class="row">
        <div><label for="q">Cari nama / email / ID anggota</label><input id="q" name="q" value="{{ request('q') }}"></div>
        <button class="btn"><x-icon name="search" :size="16"/>Cari</button>
    </div>
</form>

<div class="card table-wrap anim-in">
<table>
    <tr><th>Nama</th><th>Email</th><th>ID Anggota</th><th>Booking</th><th>Tidak hadir</th><th>Terdaftar</th><th>Status</th><th></th></tr>
    @forelse($users as $u)
    <tr>
        <td><strong>{{ $u->name }}</strong></td>
        <td>{{ $u->email }}</td>
        <td>{{ $u->member_id ?: '—' }}</td>
        <td>{{ $u->bookings_count }}</td>
        @php($pen = \App\Services\NoShowPolicy::status($u))
        <td>
            @if($pen['blocked'])
                <span class="badge badge-active">Diblokir s.d. {{ $pen['until']->format('d/m H:i') }}</span>
            @elseif($pen['count'] > 0)
                <span class="badge badge-no_show">{{ $pen['count'] }} / {{ $pen['threshold'] }} kali</span>
            @else
                <span class="muted">—</span>
            @endif
        </td>
        <td>{{ $u->created_at->format('d/m/Y') }}</td>
        <td><span class="badge {{ $u->is_active ? 'badge-on' : 'badge-off' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
        <td>
            @if($pen['blocked'] || $pen['count'] > 0)
            <form class="inline" method="POST" action="{{ route('admin.users.unblock', $u) }}"
                  onsubmit="return confirm('{{ $pen['blocked'] ? 'Buka blokir booking' : 'Reset catatan tidak hadir' }} untuk {{ addslashes($u->name) }}?')">
                @csrf<button class="btn sm ghost">{{ $pen['blocked'] ? 'Buka blokir' : 'Reset hitungan' }}</button>
            </form>
            @endif
            <form class="inline" method="POST" action="{{ route('admin.users.toggle', $u) }}">
                @csrf<button class="btn sm {{ $u->is_active ? 'danger' : '' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="8"><div class="empty"><x-icon name="users" :size="28"/><p>Belum ada pengguna.</p></div></td></tr>
    @endforelse
</table>
<div class="pagination-wrap">{{ $users->links() }}</div>
</div>
@endsection
