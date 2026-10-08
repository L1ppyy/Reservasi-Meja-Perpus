{{--
    Logo perpustakaan dengan fallback otomatis.
    - mark : versi lambang saja (tanpa tulisan) — dipakai di ukuran kecil (navbar, sidebar).
    - full : versi lengkap dengan tulisan — dipakai di ukuran besar (panel login, header mobile).
    Kalau file gambar belum ada / gagal dimuat, otomatis kembali ke ikon buku bawaan supaya
    tampilan tidak pernah rusak walau logonya belum diunggah.
--}}
@props(['variant' => 'mark', 'size' => 40])
@php
    $file = $variant === 'full' ? 'Perpus_new.png' : 'Perpus_new.png';
    $src  = asset('images/' . $file);
@endphp
<span {{ $attributes->merge(['class' => 'brand-logo']) }} style="width:{{ $size }}px;height:{{ $size }}px">
    <img src="{{ $src }}" alt="Logo Perpustakaan Kota Bogor" loading="lazy"
         onerror="this.remove()">
    <span class="brand-logo-fallback"><x-icon name="book" :size="round($size * 0.5)"/></span>
</span>
