@extends('layouts.app')
@section('title', 'Scan QR Meja')
@section('content')
<div class="page-head anim-in">
    <div>
        <h1>Scan QR meja</h1>
        <span class="muted">Arahkan kamera ke QR Code di meja Anda.</span>
    </div>
</div>

<div class="card anim-in" style="max-width:420px;margin:0 auto;text-align:center">
    <div class="scan-frame">
        <div id="reader"></div>
    </div>

    @if (session('qr_error'))
    <div class="alert err" role="alert">
        <span>{{ session('qr_error') }}</span>
    </div>
@endif

<p id="scan-msg" class="muted" role="status" aria-live="polite" style="margin-top:1rem">
    Menyiapkan kamera...
</p>

    <button id="scan-retry" class="btn" type="button" hidden>
        Coba lagi
    </button>

    <p class="muted">
        <small>Kamera memerlukan HTTPS atau localhost. Jika kamera tidak tersedia, gunakan aplikasi kamera bawaan HP untuk memindai QR meja.</small>
    </p>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const msg = document.getElementById('scan-msg');
    const retry = document.getElementById('scan-retry');

    if (typeof Html5Qrcode === 'undefined') {
        msg.textContent = 'Library scanner gagal dimuat. Periksa koneksi internet atau gunakan kamera bawaan HP.';
        return;
    }

    const scanner = new Html5Qrcode('reader');
    let done = false;
    let starting = false;

    function showRetry(message) {
        msg.textContent = message;
        retry.hidden = false;
    }

    async function stopScanner() {
        if (scanner.isScanning) {
            try {
                await scanner.stop();
            } catch (error) {
                console.warn('Scanner gagal dihentikan:', error);
            }
        }
    }

    async function startScanner() {
        if (done || starting || scanner.isScanning) return;

        starting = true;
        retry.hidden = true;
        msg.textContent = 'Meminta akses kamera...';

        try {
            await scanner.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: { width: 230, height: 230 }
                },
                async text => {
                    if (done) return;

                    const match = String(text).match(/\/checkin\/([A-Za-z0-9]+)/);

                    if (!match) {
                        msg.textContent = 'QR ini bukan QR meja perpustakaan. Silakan coba QR yang benar.';
                        return;
                    }

                    done = true;
                    msg.textContent = 'QR berhasil dibaca. Mengarahkan ke halaman check-in...';
                    retry.hidden = true;

                    await stopScanner();

                    if (done) {
                        location.href = @json(url('/checkin')) + '/' + match[1];
                    }
                },
                () => {}
            );

            if (!done) {
                msg.textContent = 'Kamera aktif. Arahkan ke QR Code meja.';
            }
        } catch (error) {
            showRetry('Tidak bisa mengakses kamera. Periksa izin kamera, koneksi HTTPS, atau gunakan kamera bawaan HP.');
        } finally {
            starting = false;
        }
    }

    retry.addEventListener('click', startScanner);

    // Hentikan kamera ketika pengguna meninggalkan halaman.
    window.addEventListener('pagehide', () => {
        done = true;
        stopScanner();
    });

    startScanner();
})();
</script>
@endpush