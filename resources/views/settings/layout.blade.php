@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
<div class="page-head anim-in">
    <div>
        <h1>Pengaturan</h1>
        <span class="muted">Kelola akun, keamanan, dan preferensi Anda.</span>
    </div>
</div>

<div class="settings anim-in">
    <nav class="snav" aria-label="Menu pengaturan">
        <a class="snav-item {{ request()->routeIs('settings.profile*') ? 'on' : '' }}" href="{{ route('settings.profile') }}"><x-icon name="person"/><span>Profil</span></a>
        <a class="snav-item {{ request()->routeIs('settings.security') ? 'on' : '' }}" href="{{ route('settings.security') }}"><x-icon name="lock"/><span>Keamanan</span></a>
        <a class="snav-item {{ request()->routeIs('settings.notifications') ? 'on' : '' }}" href="{{ route('settings.notifications') }}"><x-icon name="bell"/><span>Notifikasi</span></a>
        <a class="snav-item {{ request()->routeIs('settings.help') ? 'on' : '' }}" href="{{ route('settings.help') }}"><x-icon name="help"/><span>Bantuan &amp; FAQ</span></a>
    </nav>

    <div class="spanel">
        @yield('panel')
    </div>
</div>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/settings.js') }}"></script>
@endpush
