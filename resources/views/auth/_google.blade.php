{{-- Tombol "Masuk dengan Google" + pemisah. Hanya tampil bila GOOGLE_CLIENT_ID sudah diisi di .env.
     Pemakaian: @include('auth._google', ['label' => 'Masuk dengan Google', 'divider' => 'atau masuk dengan email']) --}}
@if(filled(config('services.google.client_id')))
    <a class="gbtn" href="{{ route('auth.google') }}">
        @include('auth._google-icon', ['size' => 20])
        <span>{{ $label ?? 'Lanjutkan dengan Google' }}</span>
    </a>
    <div class="or-sep" role="separator"><span>{{ $divider ?? 'atau' }}</span></div>

    <style>
        .gbtn{display:flex;align-items:center;justify-content:center;gap:.75rem;width:100%;padding:.78rem 1rem;background:#fff;color:var(--ink);border:1px solid var(--line);border-radius:var(--radius-sm);font-weight:600;font-size:.95rem;text-decoration:none;transition:background .15s,border-color .15s,box-shadow .15s}
        .gbtn:hover{background:var(--bg);border-color:var(--ink-3);box-shadow:var(--shadow-sm);text-decoration:none}
        .gbtn:focus-visible{outline:none;box-shadow:0 0 0 4px var(--brand-ring)}
        .or-sep{display:flex;align-items:center;gap:.8rem;margin:1.1rem 0 .2rem;color:var(--ink-3);font-size:.8rem}
        .or-sep::before,.or-sep::after{content:"";flex:1;height:1px;background:var(--line)}
    </style>
@endif
