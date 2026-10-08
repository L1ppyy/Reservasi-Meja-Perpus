/* Denah interaktif ruang baca (SVG).
   - window.DenahShapes : penggambar bentuk (dipakai juga oleh editor admin)
   - window.initDenah   : denah untuk pengunjung (status meja realtime + klik untuk booking) */
(function () {
  'use strict';

  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const CHAR_W = 0.62; // perkiraan lebar 1 huruf kapital = 0.62 x ukuran font

  /* ---------- tata teks di dalam kotak ---------- */
  function wrapText(text, maxChars) {
    const lines = [];
    let cur = '';
    String(text).split(/\s+/).filter(Boolean).forEach(w => {
      if (cur && (cur + ' ' + w).length > maxChars) { lines.push(cur); cur = w; }
      else cur = cur ? cur + ' ' + w : w;
    });
    if (cur) lines.push(cur);
    return lines;
  }

  // Pilih ukuran font terbesar (14 -> 6) agar teks muat; span = sisi panjang teks, cross = sisi lainnya.
  function fitLines(label, span, cross, fixedLines) {
    for (let fs = 14; fs >= 6; fs--) {
      const lines = fixedLines || wrapText(label, Math.max(2, Math.floor((span - 4) / (fs * CHAR_W))));
      const widest = Math.max.apply(null, lines.map(l => l.length));
      if (widest * fs * CHAR_W <= span - 4 && lines.length * fs * 1.2 <= cross - 2) return { lines, fs };
    }
    const lines = fixedLines || wrapText(label, 99);
    return { lines, fs: 6 };
  }

  // Teks di tengah kotak; diputar 90 derajat bila kotaknya tinggi-sempit.
  function boxText(label, x, y, w, h, fixedLines) {
    if (!label) return '';
    const tall = h > w * 1.5;
    const cx = x + w / 2, cy = y + h / 2;
    const f = tall ? fitLines(label, h, w, fixedLines && [fixedLines.join(' ')]) : fitLines(label, w, h, fixedLines);
    const lh = f.fs * 1.2;
    const texts = f.lines.map((ln, i) => {
      const ty = cy + (i - (f.lines.length - 1) / 2) * lh;
      const bold = (fixedLines && i === f.lines.length - 1 && !tall) ? ' font-weight="700"' : '';
      return '<text x="' + cx + '" y="' + ty + '" font-size="' + f.fs + '" text-anchor="middle" dominant-baseline="central"' + bold + '>' + esc(ln) + '</text>';
    }).join('');
    return tall ? '<g transform="rotate(-90 ' + cx + ' ' + cy + ')">' + texts + '</g>' : texts;
  }

  /* ---------- bentuk ---------- */
  function roomSvg(zone) {
    if (zone.poly) return '<polygon class="map-room" points="' + esc(zone.poly) + '"/>';
    return '<rect class="map-room" x="4" y="4" width="' + (zone.w - 8) + '" height="' + (zone.h - 8) + '"/>';
  }

  // Objek dekor: rak buku, pintu, jendela, loker, meja petugas, dll.
  function itemSvg(it, attrs) {
    const x = +it.x, y = +it.y, w = +it.w, h = +it.h;
    let body;
    if (it.type === 'bulat') {
      body = '<ellipse cx="' + (x + w / 2) + '" cy="' + (y + h / 2) + '" rx="' + w / 2 + '" ry="' + h / 2 + '"/>' + boxText(it.label, x + w * 0.12, y + h * 0.12, w * 0.76, h * 0.76);
    } else if (it.type === 'pintu' || it.type === 'jendela') {
      body = '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '"/>' +
        (it.label ? '<text x="' + (x + w / 2) + '" y="' + (y + h + 13) + '" font-size="11" text-anchor="middle">' + esc(it.label) + '</text>' : '');
    } else {
      body = '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="3"/>' + boxText(it.label, x, y, w, h);
    }
    return '<g class="mi mi-' + esc(it.type) + '" ' + (attrs || '') + '>' + body + '</g>';
  }

  // Meja yang bisa dibooking. status: available | in_use | booked | almost | edit
  function deskSvg(d, status, attrs, extraClass) {
    const x = +d.x, y = +d.y, w = +d.w, h = +d.h;
    const label = d.label || d.code;
    const parts = String(label).split(' ');
    const lines = parts.length > 1 ? [parts.slice(0, -1).join(' '), parts[parts.length - 1]] : [label];
    return '<g class="dk s-' + status + (extraClass ? ' ' + extraClass : '') + '" ' + (attrs || '') + '>' +
      '<title>' + esc(label) + '</title>' +
      '<rect x="' + x + '" y="' + y + '" width="' + w + '" height="' + h + '" rx="5"/>' +
      boxText(label, x, y, w, h, lines) + '</g>';
  }

  window.DenahShapes = { esc, roomSvg, itemSvg, deskSvg };

  /* ====================================================================
     Denah pengunjung
     ==================================================================== */
  const ICON = { available: '🟢', in_use: '🔴', booked: '🔵', almost: '🟡' };
  const LABEL = { available: 'Tersedia', in_use: 'Sedang digunakan', booked: 'Sudah dibooking', almost: 'Hampir selesai' };
  const shortName = n => n.replace(/^Ruang( Baca)?\s+/i, '');

  function statusText(d) {
    if (d.status === 'available') return d.next_at ? 'Booking berikutnya pukul ' + esc(d.next_at) : 'Siap dipakai sekarang';
    if (d.status === 'in_use') return 'Sisa waktu <b class="mono" data-countdown="' + esc(d.ends_at) + '"></b>';
    if (d.status === 'almost') return 'Sisa waktu <b class="mono" data-short data-countdown="' + esc(d.ends_at) + '"></b>';
    return d.pending ? 'Menunggu check-in (' + esc(d.starts_at) + ')' : 'Dibooking mulai pukul ' + esc(d.starts_at);
  }

  window.initDenah = function (cfg) {
    const root = cfg.el;
    const known = new Set(cfg.zones.map(z => z.name));
    let payload = cfg.initial;
    let sel = null;

    root.innerHTML = '<div class="map-tabs" role="tablist"></div><div class="map-scroll"></div>' +
      '<div class="map-chips"></div><div class="card desk-info" aria-live="polite"></div>';
    const tabs = root.querySelector('.map-tabs');
    const scroll = root.querySelector('.map-scroll');
    const chips = root.querySelector('.map-chips');
    const info = root.querySelector('.desk-info');

    const allZones = () => {
      const extra = Array.from(new Set(payload.desks.map(d => d.zone))).filter(n => !known.has(n))
        .map(n => ({ name: n, w: 0, h: 0, poly: null }));
      return cfg.zones.concat(extra);
    };
    const desksOf = z => payload.desks.filter(d => d.zone === z.name);
    let zi = Math.max(0, allZones().findIndex(z => desksOf(z).length));

    function renderTabs() {
      tabs.innerHTML = allZones().map((z, i) => {
        const ds = desksOf(z), free = ds.filter(d => d.status === 'available').length;
        return '<button type="button" role="tab" data-z="' + i + '" class="' + (i === zi ? 'on' : '') + '" aria-selected="' + (i === zi) + '">' +
          esc(shortName(z.name)) + '<small>' + free + ' dari ' + ds.length + ' kosong</small></button>';
      }).join('');
    }

    function renderMap() {
      const z = allZones()[zi];
      const placed = desksOf(z).filter(d => d.x != null && d.y != null && d.w && d.h);
      const items = cfg.items.filter(i => i.zone === z.name);
      scroll.hidden = !z.w;
      if (z.w) {
        scroll.innerHTML = '<svg viewBox="0 0 ' + z.w + ' ' + z.h + '" role="group" aria-label="Denah ' + esc(z.name) + '">' +
          roomSvg(z) + items.map(i => itemSvg(i)).join('') +
          placed.map(d => deskSvg(d, d.status, 'data-id="' + d.id + '" tabindex="0" role="button" aria-label="' + esc(d.label || d.code) + ', ' + LABEL[d.status] + '"', d.id === sel ? 'sel' : '')).join('') +
          '</svg>';
      }
      // meja aktif yang belum diberi posisi di denah tetap bisa dipilih lewat tombol
      const loose = desksOf(z).filter(d => !placed.includes(d));
      chips.innerHTML = loose.length
        ? '<span class="muted">Belum ada di denah:</span> ' + loose.map(d =>
          '<a class="chip s-' + d.status + '" href="' + esc(cfg.bookUrl) + '?desk=' + d.id + '">' + esc(d.label || d.code) + ' · ' + LABEL[d.status] + '</a>').join('')
        : '';
    }

    function renderInfo() {
      const d = sel != null ? payload.desks.find(x => x.id === sel) : null;
      if (!d) {
        info.innerHTML = '<p class="muted">👆 Ketuk salah satu meja di denah untuk melihat statusnya dan memesannya.</p>';
        return;
      }
      info.innerHTML = '<div class="di-head"><strong>' + esc(d.label || d.code) + '</strong> ' +
        '<span class="muted">' + esc(d.code) + ' · ' + esc(shortName(d.zone)) + ' · ' + esc(d.capacity) + ' orang</span></div>' +
        '<p class="di-st">' + ICON[d.status] + ' <strong>' + LABEL[d.status] + '</strong> — ' + statusText(d) + '</p>' +
        (d.user ? '<p class="muted">Pengguna: ' + esc(d.user) + '</p>' : '') +
        '<a class="btn" href="' + esc(cfg.bookUrl) + '?desk=' + d.id + '">Booking meja ini</a>';
      if (window.tickNow) window.tickNow();
    }

    function renderAll() {
      if (window.setServerTime) window.setServerTime(payload.server_time);
      renderTabs(); renderMap(); renderInfo();
      if (window.tickNow) window.tickNow();
    }

    function pick(e) {
      const g = e.target.closest && e.target.closest('.dk');
      if (!g) return;
      sel = +g.dataset.id;
      renderMap(); renderInfo();
    }
    scroll.addEventListener('click', pick);
    scroll.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(e); } });
    tabs.addEventListener('click', e => {
      const b = e.target.closest('button[data-z]');
      if (!b) return;
      zi = +b.dataset.z; sel = null; renderAll();
    });

    const load = async () => {
      try {
        const r = await fetch(cfg.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (r.ok) { payload = await r.json(); renderAll(); }
      } catch (e) { /* jaringan putus: pakai data terakhir */ }
    };
    setInterval(load, cfg.interval || 10000);
    renderAll();
  };
})();
