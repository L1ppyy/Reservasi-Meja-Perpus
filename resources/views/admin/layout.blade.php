@extends('layouts.app')
@section('title', 'Editor Denah')
@section('content')
<div class="page-head">
    <div>
        <h1>Editor Denah</h1>
        <span class="muted">Atur posisi meja dan perabot sesuai kondisi ruangan asli. Perubahan baru tampil ke pengunjung setelah disimpan.</span>
    </div>
</div>
<div id="editor"></div>
@endsection

@push('scripts')
<script src="{{ asset('js/denah.js') }}"></script>
<script src="{{ asset('js/denah-editor.js') }}"></script>
<script>
initDenahEditor({
    el: document.getElementById('editor'),
    saveUrl: @json(route('admin.layout.update')),
    csrf: @json(csrf_token()),
    zones: @json($zones),
    types: @json($types),
    desks: @json($desks),
    items: @json($items)
});
</script>
@endpush
