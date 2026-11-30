@extends('layouts.app')
@section('title', $desk->exists ? 'Edit Meja' : 'Tambah Meja')
@section('content')
<div class="page-head anim-in"><h1>{{ $desk->exists ? 'Edit meja ' . $desk->code : 'Tambah meja' }}</h1></div>

<form class="card anim-in" style="max-width:560px" method="POST"
      action="{{ $desk->exists ? route('admin.desks.update', $desk) : route('admin.desks.store') }}">
    @csrf
    @if($desk->exists) @method('PUT') @endif

    <label for="code">Nomor / kode meja</label>
    <input id="code" name="code" value="{{ old('code', $desk->code) }}" placeholder="MEJA 13" required>

    <label for="name">Nama meja</label>
    <input id="name" name="name" value="{{ old('name', $desk->name) }}" placeholder="Meja baca dekat jendela" required>

    <label for="zone">Ruang baca / zona</label>
    <select id="zone" name="zone" required>
        @foreach(config('library.zones') as $z)
            <option value="{{ $z }}" @selected(old('zone', $desk->zone) === $z)>{{ $z }}</option>
        @endforeach
        @if($desk->exists && !in_array($desk->zone, config('library.zones'), true))
            <option value="{{ $desk->zone }}" selected>{{ $desk->zone }} (lama, pilih ruang baru)</option>
        @endif
    </select>

    <label for="capacity">Kapasitas (orang)</label>
    <input id="capacity" type="number" name="capacity" min="1" max="20" value="{{ old('capacity', $desk->capacity) }}" required>

    <p style="margin-top:1.3rem">
        <button class="btn" type="submit" data-processing-label="Menyimpan meja...">Simpan</button>
        <a class="btn ghost" href="{{ route('admin.desks.index') }}">Batal</a>
    </p>
</form>

@push('scripts')
<script>
(function () {
    const form = document.querySelector('form[action*="/admin/desks"]');
    if (!form) return;

    const button = form.querySelector('[data-processing-label]');
    if (!button) return;

    let submitting = false;

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }

        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = button.dataset.processingLabel;
    });
})();
</script>
@endpush
@endsection