@extends('layouts.app')
@section('title', 'Booking Meja')
@section('content')
<div class="page-head anim-in">
    <div><h1>Booking meja</h1><span class="muted">Jam operasional {{ $openTime }}–{{ $closeTime }}. Jam yang bentrok otomatis dinonaktifkan.</span></div>
</div>

<form method="POST" action="{{ route('bookings.store') }}" class="card anim-in" id="bk-form">
    @csrf
    <div class="row">
        <div>
            <label for="desk_id">Pilih meja</label>
            <select id="desk_id" name="desk_id" required>
                @php($lastZone = null)
                @foreach($desks as $d)
                    @if($d->zone !== $lastZone)
                        @if($lastZone !== null)</optgroup>@endif
                        <optgroup label="{{ $d->zone }}">
                        @php($lastZone = $d->zone)
                    @endif
                    <option value="{{ $d->id }}" @selected($selected === (int) $d->id)>{{ $d->code }} ({{ $d->capacity }} orang)</option>
                @endforeach
                @if($lastZone !== null)</optgroup>@endif
            </select>
        </div>
        <div>
            <label for="date">Pilih tanggal</label>
            <input id="date" type="date" name="date" min="{{ $minDate }}" max="{{ $maxDate }}" value="{{ old('date', $minDate) }}" required>
        </div>
        <div>
            <label for="duration">Pilih durasi</label>
            <select id="duration" name="duration" required>
                @foreach($durations as $m)
                    <option value="{{ $m }}" @selected((int) old('duration', 60) === $m)>
                        {{ intdiv($m, 60) ? intdiv($m, 60) . ' jam' : '' }}{{ ($m % 60 && intdiv($m, 60)) ? ' ' : '' }}{{ $m % 60 ? ($m % 60) . ' menit' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <label>Pilih jam mulai</label>
    <div id="slots" class="slots" aria-live="polite"><div class="slot-skel"><i></i><i></i><i></i><i></i><i></i><i></i></div></div>
    <p class="muted" id="slot-note" style="margin:.6rem 0 0"></p>

    <p style="margin-top:1.3rem"><button class="btn" id="submit-btn"><x-icon name="calendar" :size="16"/>Booking sekarang</button></p>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const deskEl = document.getElementById('desk_id'), dateEl = document.getElementById('date'),
          durEl = document.getElementById('duration'), box = document.getElementById('slots'),
          note = document.getElementById('slot-note');
    const oldTime = @json(old('start_time'));
    let chosen = oldTime, seq = 0;

    async function loadSlots() {
        const my = ++seq;
        box.innerHTML = '<div class="slot-skel"><i></i><i></i><i></i><i></i><i></i><i></i></div>'; note.textContent = '';
        const url = @json(url('/api/desks')) + '/' + deskEl.value + '/slots?date=' + dateEl.value + '&duration=' + durEl.value;
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) throw new Error();
            const j = await r.json();
            if (my !== seq) return;
            if (j.closed) { box.innerHTML = '<span class="muted">Perpustakaan tutup pada tanggal ini.</span>'; return; }
            if (!j.slots.some(s => s.available)) note.textContent = 'Tidak ada jam kosong dengan durasi ini. Coba durasi lebih singkat, tanggal, atau meja lain.';
            box.innerHTML = j.slots.map(s =>
                '<label class="slot"><input type="radio" name="start_time" value="' + s.time + '"' +
                (s.available ? '' : ' disabled') + (s.available && s.time === chosen ? ' checked' : '') + '><span>' + s.time + '</span></label>'
            ).join('');
            box.querySelectorAll('input').forEach(i => i.addEventListener('change', () => chosen = i.value));
        } catch (e) {
            box.innerHTML = '<span class="muted">Gagal memuat jam. Muat ulang halaman.</span>';
        }
    }
    [deskEl, dateEl, durEl].forEach(el => el.addEventListener('change', loadSlots));
    loadSlots();
})();
</script>
@endpush
