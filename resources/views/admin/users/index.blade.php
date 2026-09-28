@extends('layouts.app')
@section('title', 'Kelola Pengguna')
@section('content')
<div class="page-head"><div><h1>Kelola Pengguna</h1><span class="muted">Akun yang dinonaktifkan tidak bisa login.</span></div></div>

<form method="GET" class="card">
    <div class="row">
        <div><label for="q">Cari nama / email / ID anggota</label><input id="q" name="q" value="{{ request('q') }}"></div>
        <button class="btn">Cari</button>
    </div>
</form>

<div class="card table-wrap">
<table>
    <tr><th>Nama</th><th>Email</th><th>ID Anggota</th><th>Booking</th><th>Terdaftar</th><th>Status</th><th></th></tr>
    @forelse($users as $u)
    <tr>
        <td><strong>{{ $u->name }}</strong></td>
        <td>{{ $u->email }}</td>
        <td>{{ $u->member_id ?: '—' }}</td>
        <td>{{ $u->bookings_count }}</td>
        <td>{{ $u->created_at->format('d/m/Y') }}</td>
        <td><span class="badge {{ $u->is_active ? 'badge-on' : 'badge-off' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
        <td>
            <form class="inline" method="POST" action="{{ route('admin.users.toggle', $u) }}">
                @csrf<button class="btn sm {{ $u->is_active ? 'danger' : '' }}">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </td>
    </tr>
    @empty
    <tr><td colspan="7" class="muted">Belum ada pengguna.</td></tr>
    @endforelse
</table>
<div style="margin-top:.8rem">{{ $users->links() }}</div>
</div>
@endsection
