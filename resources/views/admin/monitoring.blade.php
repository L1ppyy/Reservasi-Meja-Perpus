@extends('layouts.app')
@section('title', 'Monitoring Realtime')
@section('content')
<div class="page-head">
    <div><h1>Monitoring Realtime</h1><span class="muted">Diperbarui setiap 5 detik · <span id="mon-summary" class="mono"></span></span></div>
</div>
<div class="legend">
    <span>🟢 Tersedia</span><span>🔴 Digunakan (sisa waktu)</span><span>🟡 Hampir selesai</span><span>🔵 Booking / menunggu check-in</span>
</div>
<div id="mon" class="mon"></div>
@endsection

@push('scripts')
<script>
initBoard({
    type: 'monitor',
    el: document.getElementById('mon'),
    url: @json(route('admin.monitoring.data')),
    interval: 5000,
    initial: @json($payload)
});
</script>
@endpush
