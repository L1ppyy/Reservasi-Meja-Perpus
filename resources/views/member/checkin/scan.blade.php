@extends('layouts.app')
@section('title', 'Scan QR Meja')
@section('content')
<div class="page-head"><div><h1>Scan QR Meja</h1><span class="muted">Arahkan kamera ke QR Code di meja Anda.</span></div></div>
<div class="card" style="max-width:520px">
    <div id="reader" style="width:100%"></div>
    <p id="scan-msg" class="muted"></p>
    <p class="muted"><small>Kamera hanya bisa dipakai jika situs dibuka lewat HTTPS. Alternatif: scan QR dengan aplikasi kamera bawaan HP.</small></p>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const msg = document.getElementById('scan-msg');
    if (typeof Html5Qrcode === 'undefined') { msg.textContent = 'Library scanner gagal dimuat (cek koneksi internet).'; return; }
    const scanner = new Html5Qrcode('reader');
    let done = false;
    scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 240, height: 240 } }, text => {
        if (done) return;
        const m = String(text).match(/\/checkin\/([A-Za-z0-9]+)/);
        if (!m) { msg.textContent = 'QR ini bukan QR meja perpustakaan.'; return; }
        done = true;
        scanner.stop().finally(() => location.href = @json(url('/checkin')) + '/' + m[1]);
    }).catch(() => { msg.textContent = 'Tidak bisa mengakses kamera. Izinkan akses kamera atau gunakan aplikasi kamera bawaan.'; });
})();
</script>
@endpush
