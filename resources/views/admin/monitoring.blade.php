@extends('layouts.app')
@section('title', 'Monitoring Realtime')
@section('content')
<div class="page-head anim-in">
    <div><h1>Monitoring realtime</h1><span class="muted">Diperbarui setiap 5 detik</span></div>
</div>
<div id="mon-summary" class="mon-summary-bar anim-in"></div>
<div id="mon" class="mon"></div>
@endsection

@push('scripts')
<script type="module">
window.initBoard({
    type: 'monitor',
    el: document.getElementById('mon'),
    url: @json(route('admin.monitoring.data')),
    interval: 5000,
    initial: @json($payload)
});
</script>
@endpush
