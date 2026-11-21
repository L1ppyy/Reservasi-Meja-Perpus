@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="page-head anim-in">
    <div>
        <p class="eyebrow">PUSAT PEMBERITAHUAN</p>
        <h1>Notifikasi</h1>
        <p class="muted">Informasi terbaru seputar booking dan penggunaan meja Anda.</p>
    </div>
    @if(auth()->user()->unreadNotifications()->where('type', \App\Notifications\BookingInAppNotification::class)->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="btn ghost sm" type="submit">Tandai semua dibaca</button>
        </form>
    @endif
</div>

<section class="card notification-list">
    @forelse($notifications as $notification)
        @php($data = $notification->data)
        <article class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
            <span class="notification-mark"><x-icon name="{{ str_contains($data['event'] ?? '', 'cancel') ? 'calendar' : (str_contains($data['event'] ?? '', 'reminder') ? 'clock' : 'bell') }}"/></span>
            <div class="notification-copy">
                <div class="notification-title-row">
                    <b>{{ $data['title'] ?? 'Pemberitahuan Libra Seat' }}</b>
                    @unless($notification->read_at)<span class="notification-dot" aria-label="Belum dibaca"></span>@endunless
                </div>
                <p>{{ $data['message'] ?? '' }}</p>
                <small>{{ $notification->created_at->locale('id')->diffForHumans() }}</small>
            </div>
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf<button class="btn subtle sm" type="submit">{{ $notification->read_at ? 'Lihat' : 'Buka' }}</button></form>
        </article>
    @empty
        <div class="notification-empty">
            <span><x-icon name="bell" :size="28"/></span>
            <b>Belum ada notifikasi</b>
            <p class="muted">Pemberitahuan booking dan pengingat sesi akan muncul di sini.</p>
        </div>
    @endforelse
    @if($notifications->hasPages())<div class="notification-pagination">{{ $notifications->links() }}</div>@endif
</section>
@endsection
