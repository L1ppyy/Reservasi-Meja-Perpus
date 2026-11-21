@extends('settings.layout')
@section('title', 'Notifikasi')

@section('panel')
<section class="card sset-card">
    <header class="sset-head">
        <h2>Notifikasi &amp; pengingat</h2>
        <p class="muted">Atur pengingat browser. Pemberitahuan booking juga tersimpan di pusat notifikasi melalui ikon lonceng.</p>
    </header>

    <div class="pref">
        <div class="pref-txt">
            <b>Notifikasi browser</b>
            <small>Pengingat tetap muncul di pojok layar walau Anda sedang membuka tab lain.</small>
            <small id="np-blocked" class="warn-text" hidden>Notifikasi diblokir. Buka pengaturan situs di browser (ikon gembok di kolom alamat), lalu izinkan Notifikasi.</small>
        </div>
        <div class="pref-ctl">
            <span class="status-pill" id="np-status">Memeriksa…</span>
            <button type="button" class="btn sm" id="np-enable" hidden>Aktifkan</button>
        </div>
    </div>

    <div class="pref">
        <div class="pref-txt">
            <b>Suara pengingat</b>
            <small>Bunyi singkat saat waktu hampir habis. Matikan jika Anda berada di ruang baca yang tenang.</small>
        </div>
        <label class="switch" aria-label="Suara pengingat"><input type="checkbox" id="pref-sound" checked><i></i></label>
    </div>

    <div class="pref" id="row-vibrate">
        <div class="pref-txt">
            <b>Getar</b>
            <small>Getarkan HP saat pengingat muncul (hanya di perangkat yang mendukung).</small>
        </div>
        <label class="switch" aria-label="Getar"><input type="checkbox" id="pref-vibrate" checked><i></i></label>
    </div>

    <p class="actions" style="margin-top:1rem">
        <button type="button" class="btn ghost" id="np-test">Coba pengingat</button>
        <span class="muted" id="np-test-msg" aria-live="polite"></span>
    </p>
</section>

<section class="card sset-card">
    <h3>Kapan pengingat muncul?</h3>
    <ul class="plain-list">
        <li>Saat sisa waktu <b>15 menit</b>.</li>
        <li>Saat sisa waktu <b>5 menit</b>, agar sempat merapikan barang atau memperpanjang.</li>
        <li>Saat waktu penggunaan <b>habis</b>.</li>
    </ul>
    <p class="hint">Pengingat browser hanya muncul selama halaman {{ config('app.name') }} terbuka. Pemberitahuan booking dan pengingat jadwal tersimpan di pusat notifikasi akun Anda, sehingga dapat dibuka kembali melalui ikon lonceng.</p>
</section>
@endsection
