@extends('layouts.app')
@section('title', 'Booking Meja')
@section('content')
@include('partials.penalty-banner')
@php($penaltyBlocked = auth()->user() && !auth()->user()->isAdmin() && \App\Services\NoShowPolicy::isBlocked(auth()->user()))
<div class="page-head anim-in">
    <div>
        <h1>Booking meja</h1>
        <span class="muted">Jam operasional berbeda untuk tiap ruangan dan tanggal. Jam yang bentrok atau di luar jam buka otomatis dinonaktifkan.</span>
        <details style="margin-top:.45rem">
            <summary class="muted" style="cursor:pointer">Lihat jam operasional</summary>
            <ul class="muted" style="margin:.4rem 0 0;padding-left:1.1rem">
                @foreach($scheduleLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </details>
    </div>
</div>

<form method="POST" action="{{ route('bookings.store') }}" class="card anim-in" id="bk-form">
    @csrf
    <div id="room-pick" class="room-pick"></div>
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

    <div style="margin-top:1.1rem">
        <label for="purpose">Tujuan penggunaan meja</label>
        <select id="purpose" name="purpose" required>
            <option value="">Pilih tujuan penggunaan</option>
            @foreach(\App\Models\Booking::PURPOSES as $value => $label)
                <option value="{{ $value }}" @selected(old('purpose') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <small class="muted">Pilih tujuan yang paling sesuai dengan kegiatan Anda.</small>
    </div>

    <div id="purpose-detail-wrap" style="display:none;margin-top:.8rem">
        <label for="purpose_detail">Jelaskan tujuan penggunaan</label>
        <input id="purpose_detail" type="text" name="purpose_detail" maxlength="150" value="{{ old('purpose_detail') }}" placeholder="Contoh: Membaca novel, menyusun laporan penelitian, dll.">
    </div>

    <label style="margin-top:1.1rem">Pilih jam mulai</label>
    <div id="slots" class="slots" aria-live="polite"><div class="slot-skel"><i></i><i></i><i></i><i></i><i></i><i></i></div></div>
    <p class="muted" id="slot-note" style="margin:.6rem 0 0"></p>
<p style="margin-top:1.3rem">
    <button class="btn" id="submit-btn" @disabled($penaltyBlocked) type="submit">
        <x-icon name="calendar" :size="16"/>
        <span id="submit-label">Booking sekarang</span>
    </button>
</p>
</form>
@endsection

@push('scripts')
<style>
    .room-pick{margin-bottom:1.1rem}
    .room-pick:empty{display:none}
    .room-pills{display:flex;flex-wrap:wrap;gap:.5rem}
    .room-pill{position:relative;display:block;margin:0;font-weight:inherit}
    .room-pill input{position:absolute;inset:0;width:100%;height:100%;margin:0;padding:0;border:0;opacity:0;cursor:pointer}
    .room-pill span{display:inline-flex;align-items:center;padding:.55rem .95rem;border:1.5px solid var(--line);border-radius:999px;background:#fff;font-weight:600;font-size:.88rem;color:var(--ink-2);transition:background .15s,border-color .15s,color .15s}
    .room-pill:hover span{border-color:var(--ink-3)}
    .room-pill input:checked + span{background:var(--brand);border-color:var(--brand);color:#fff}
    .room-pill input:focus-visible + span{box-shadow:0 0 0 4px var(--brand-ring)}
    .room-pick small{display:block;margin-top:.5rem}
    @media (max-width:520px){ #bk-form .row>*{min-width:100%} }   /* HP: tiap isian selebar form agar nama meja tidak terpotong */
</style>
<script>
// [RUANGAN] Pilih ruangan dulu, lalu daftar meja hanya berisi meja ruangan itu.
// Daftar ruangan dibaca dari <optgroup> pada <select> yang sudah dirender server; bila skrip ini gagal,
// form tetap berfungsi seperti biasa (semua meja terkelompok per ruangan).
(function () {
    const sel = document.getElementById('desk_id'), box = document.getElementById('room-pick');
    if (!sel || !box) return;

    const rooms = Array.from(sel.querySelectorAll('optgroup')).map(g => ({
        name: g.label,
        desks: Array.from(g.querySelectorAll('option')).map(o => ({ value: o.value, text: o.textContent.trim() })),
    })).filter(r => r.desks.length);
    if (rooms.length < 2) return;   // hanya satu ruangan: tidak perlu memilih ruangan

    const short = z => z.replace(/^(Ruang Baca|Ruang)\s+/, '');
    let current = Math.max(0, rooms.findIndex(r => r.desks.some(d => d.value === sel.value)));

    box.innerHTML = '<label>Pilih ruangan</label><div class="room-pills" role="radiogroup" aria-label="Pilih ruangan"></div>' +
        '<small class="muted" id="room-count" aria-live="polite"></small>';
    const pills = box.querySelector('.room-pills'), countEl = box.querySelector('#room-count');

    function show(i, notify) {
        current = i;
        const keep = sel.value;
        sel.innerHTML = '';
        rooms[i].desks.forEach(d => { const o = document.createElement('option'); o.value = d.value; o.textContent = d.text; sel.appendChild(o); });
        sel.value = rooms[i].desks.some(d => d.value === keep) ? keep : rooms[i].desks[0].value;
        countEl.textContent = rooms[i].desks.length + ' meja di ' + short(rooms[i].name);
        if (notify) sel.dispatchEvent(new Event('change', { bubbles: true }));   // muat ulang jam untuk meja baru
    }

    rooms.forEach((r, i) => {
        const l = document.createElement('label'), inp = document.createElement('input'), sp = document.createElement('span');
        l.className = 'room-pill';
        inp.type = 'radio'; inp.name = 'room'; inp.value = String(i); inp.checked = i === current;
        inp.setAttribute('form', 'tanpa-form');   // pilihan ruangan hanya untuk tampilan, tidak ikut terkirim
        sp.textContent = short(r.name);
        l.appendChild(inp); l.appendChild(sp); pills.appendChild(l);
        inp.addEventListener('change', () => { if (inp.checked) show(i, true); });
    });

    show(current, false);
})();
</script>
<script>
(function () {
    const deskEl = document.getElementById('desk_id'), dateEl = document.getElementById('date'),
          durEl = document.getElementById('duration'), purposeEl = document.getElementById('purpose'),
          purposeDetailWrap = document.getElementById('purpose-detail-wrap'), purposeDetailEl = document.getElementById('purpose_detail'),
          box = document.getElementById('slots'),
          note = document.getElementById('slot-note');
    const oldTime = @json(old('start_time'));
    function syncPurposeDetail() {
        const isOther = purposeEl.value === 'lainnya';
        purposeDetailWrap.style.display = isOther ? 'block' : 'none';
        purposeDetailEl.required = isOther;
        if (!isOther) purposeDetailEl.value = '';
    }
    purposeEl.addEventListener('change', syncPurposeDetail);
    syncPurposeDetail();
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
            if (j.closed) {
                const sp = document.createElement('span');
                sp.className = 'muted';
                sp.textContent = j.reason || 'Perpustakaan tutup pada tanggal ini.';
                box.innerHTML = '';
                box.appendChild(sp);
                return;
            }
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

(function () {
    const form = document.getElementById('bk-form');
    const button = document.getElementById('submit-btn');
    const label = document.getElementById('submit-label');

    if (!form || !button || !label) return;

    let submitting = false;

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }

        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        label.textContent = 'Memproses booking...';
    });
})();
</script>
@endpush
