/* Denah interaktif — Perpustakaan Kota Bogor
   Tab ruangan -> denah mini per ruangan (SVG, layout otomatis) -> klik meja -> panel detail + reservasi.
   Pan & zoom lewat mouse drag / roda mouse (desktop) dan drag / cubit dua jari (HP). */
(function () {
  'use strict';
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  const ICON = { available: '🟢', in_use: '🔴', booked: '🔵', almost: '🟡' };
  const LABEL = { available: 'Tersedia', in_use: 'Sedang digunakan', booked: 'Sudah dibooking', almost: 'Hampir selesai' };

  // Ukuran "kanvas" kalau sebuah ruangan belum punya denah asli di room-plans.js (fallback grid otomatis).
  const FALLBACK_W = 640, FALLBACK_H = 460, PAD = 46, FOOT = 64;

  window.initDenahMap = function (cfg) {
    const root = cfg.el;
    const zones = cfg.zones;                 // urutan tab, dari server (config library.zones)
    const bookUrl = cfg.bookUrl;
    let allDesks = [];                       // daftar meja terbaru dari server (flat, semua ruangan)
    let zone = zones[0] || null;
    let layoutCache = {};                    // { [zone]: [{id, x, y, w, h}, ...] } — dihitung sekali per set meja
    let layoutKey = {};                      // { [zone]: "id1,id2,..." } untuk deteksi kapan perlu dihitung ulang
    let selectedId = null;
    let view = { scale: 1, tx: 0, ty: 0 };
    let dragging = null;                     // {x,y,tx,ty} saat pan satu jari/mouse
    let pinch = null;                        // {dist, scale, cx, cy} saat cubit dua jari

    root.innerHTML =
      '<div class="zone-tabs" role="tablist"></div>' +
      '<div class="denah-layout">' +
        '<div class="denah-map-wrap">' +
          '<div class="denah-map" tabindex="0" aria-label="Denah ruangan, seret untuk geser, gulir untuk zoom"></div>' +
          '<div class="map-zoom no-print">' +
            '<button type="button" data-zoom="in" aria-label="Perbesar">+</button>' +
            '<button type="button" data-zoom="out" aria-label="Perkecil">–</button>' +
          '</div>' +
          '<div class="map-hint muted">Seret untuk geser &middot; cubit/gulir untuk zoom</div>' +
        '</div>' +
        '<div class="denah-panel" id="denah-panel"></div>' +
      '</div>' +
      '<div class="sheet-scrim" id="denah-scrim"></div>';

    const tabsEl  = root.querySelector('.zone-tabs');
    const mapEl   = root.querySelector('.denah-map');
    const panelEl = root.querySelector('#denah-panel');
    const scrimEl = root.querySelector('#denah-scrim');
    const wrapEl  = root.querySelector('.denah-map-wrap');

    /* ---------------- tab ruangan ---------------- */
    function renderTabs() {
      tabsEl.innerHTML = zones.map(z => {
        const count = allDesks.filter(d => d.zone === z).length;
        return '<button type="button" class="ztab' + (z === zone ? ' on' : '') + '" data-zone="' + esc(z) + '" role="tab" aria-selected="' + (z === zone) + '">' +
          esc(z) + '<span class="n">' + count + '</span></button>';
      }).join('');
    }
    tabsEl.addEventListener('click', e => {
      const btn = e.target.closest('.ztab');
      if (!btn) return;
      zone = btn.dataset.zone;
      resetView();
      closePanel();
      renderTabs();
      renderMap();
    });

    /* ---------------- layout: denah asli (room-plans.js) + cadangan grid otomatis ---------------- */
    function computeLayout(z) {
      const desks = allDesks.filter(d => d.zone === z);
      const key = desks.map(d => d.id + ':' + d.code).sort().join(',');
      if (layoutKey[z] === key) return layoutCache[z];

      const plan = (window.ROOM_PLANS || {})[z] || null;
      let result;

      if (plan) {
        const byCode = {};
        const unmatched = [];
        desks.forEach(d => {
          const pos = plan.desks[d.code];
          if (pos) byCode[d.id] = Object.assign({ id: d.id }, pos);
          else unmatched.push(d);
        });

        let vbW = plan.w, vbH = plan.h;
        const items = Object.values(byCode);

        // Meja yang belum terpetakan di denah asli -> ditaruh di baris cadangan paling bawah,
        // supaya tetap kelihatan & bisa dipesan walau posisinya belum digambar manual.
        if (unmatched.length) {
          const cols = Math.max(3, Math.min(8, Math.ceil(Math.sqrt(unmatched.length * 2))));
          const cellW = plan.w / cols, deskW = Math.min(54, cellW * 0.7), deskH = 34;
          const rows = Math.ceil(unmatched.length / cols);
          const extraH = 34 + rows * (deskH + 10);
          unmatched.forEach((d, i) => {
            const col = i % cols, row = Math.floor(i / cols);
            items.push({
              id: d.id,
              x: cellW * col + (cellW - deskW) / 2,
              y: plan.h + 30 + row * (deskH + 10),
              w: deskW, h: deskH,
            });
          });
          vbH = plan.h + extraH;
        }

        result = { items, plan, vbW, vbH, extra: unmatched.length > 0 };
      } else {
        // Belum ada denah asli untuk ruangan ini -> grid otomatis rapi, seperti sebelumnya.
        const n = Math.max(1, desks.length);
        const cols = Math.max(2, Math.min(6, Math.ceil(Math.sqrt(n * 1.5))));
        const rows = Math.ceil(n / cols);
        const innerW = FALLBACK_W - PAD * 2, innerH = FALLBACK_H - PAD - FOOT;
        const cellW = innerW / cols, cellH = innerH / rows;
        const deskW = Math.min(76, cellW * 0.62), deskH = Math.min(52, cellH * 0.56);
        const items = desks.map((d, i) => {
          const col = i % cols, row = Math.floor(i / cols);
          return {
            id: d.id,
            x: PAD + cellW * col + (cellW - deskW) / 2,
            y: PAD + cellH * row + (cellH - deskH) / 2,
            w: deskW, h: deskH,
          };
        });
        result = { items, plan: null, vbW: FALLBACK_W, vbH: FALLBACK_H, cols };
      }

      layoutCache[z] = result;
      layoutKey[z] = key;
      return result;
    }

    /* ---------------- gambar SVG ruangan ---------------- */
    function deskSvg(d, pos) {
      const cx = pos.x + pos.w / 2, cy = pos.y + pos.h / 2;
      const short = d.code.replace(/^[A-Z]+-|^MEJA\s*/i, '');
      const fs = pos.h < 30 ? 11 : 13;
      return '<g class="dmark s-' + d.status + '" tabindex="0" role="button" aria-label="Meja ' + esc(short) +
        ', ' + LABEL[d.status] + '" data-id="' + d.id + '">' +
          '<rect x="' + pos.x + '" y="' + pos.y + '" width="' + pos.w + '" height="' + pos.h + '" rx="7"/>' +
          '<circle cx="' + (pos.x + pos.w - 8) + '" cy="' + (pos.y + 8) + '" r="4" class="st-dot"/>' +
          '<text x="' + cx + '" y="' + (cy + fs / 3) + '" font-size="' + fs + '" text-anchor="middle">' + esc(short) + '</text>' +
        '</g>';
    }

    function furnitureSvg(item) {
      if (item.type === 'seat-grid') {
        let out = '<g class="seat-grid">';
        for (let r = 0; r < item.rows; r++) {
          for (let c = 0; c < item.cols; c++) {
            out += '<rect x="' + (item.x + c * (item.cell + item.gap)) + '" y="' + (item.y + r * (item.cell + item.gap)) +
              '" width="' + item.cell + '" height="' + item.cell + '" rx="3"/>';
          }
        }
        return out + '</g>';
      }
      if (item.type === 'circle') {
        return '<g class="furn circ">' +
          '<circle cx="' + item.x + '" cy="' + item.y + '" r="' + item.r + '"/>' +
          '<text x="' + item.x + '" y="' + item.y + '" text-anchor="middle">' + esc(item.label) + '</text>' +
        '</g>';
      }
      // shelf / box
      const cx = item.x + item.w / 2, cy = item.y + item.h / 2;
      const rotate = item.vertical ? ' transform="rotate(-90 ' + cx + ' ' + cy + ')"' : '';
      return '<g class="furn ' + (item.type === 'shelf' ? 'shelf' : 'box') + '">' +
        '<rect x="' + item.x + '" y="' + item.y + '" width="' + item.w + '" height="' + item.h + '" rx="3"/>' +
        '<text x="' + cx + '" y="' + cy + '"' + rotate + '>' + esc(item.label) + '</text>' +
      '</g>';
    }

    function entranceSvg(x, y) {
      return '<g class="entrance" transform="translate(' + x + ',' + y + ')">' +
          '<path d="M-14,-18 L0,-30 L14,-18" />' +
          '<text y="8" text-anchor="middle">PINTU MASUK</text>' +
        '</g>';
    }

    function renderMap() {
      if (!zone) { mapEl.innerHTML = '<div class="empty"><p>Belum ada ruangan aktif.</p></div>'; return; }
      const layout = computeLayout(zone);
      const desks = allDesks.filter(d => d.zone === zone);
      const byId = {}; layout.items.forEach(it => byId[it.id] = it);
      const plan = layout.plan;

      const entrance = plan ? plan.entrance : { x: layout.vbW / 2, y: layout.vbH - FOOT + 38 };

      const svg =
        '<svg viewBox="0 0 ' + layout.vbW + ' ' + layout.vbH + '" class="room-svg">' +
          '<rect class="room-wall" x="4" y="4" width="' + (layout.vbW - 8) + '" height="' + (layout.vbH - 8) + '" rx="16"/>' +
          (plan ? plan.furniture.map(furnitureSvg).join('') : '') +
          (layout.extra ? '<line class="extra-sep" x1="8" y1="' + (plan.h + 14) + '" x2="' + (layout.vbW - 8) + '" y2="' + (plan.h + 14) + '"/>' +
            '<text class="extra-label" x="14" y="' + (plan.h + 10) + '">Meja lainnya</text>' : '') +
          desks.map(d => byId[d.id] ? deskSvg(d, byId[d.id]) : '').join('') +
          entranceSvg(entrance.x, entrance.y) +
        '</svg>';

      mapEl.innerHTML = svg;
      mapEl.style.aspectRatio = layout.vbW + ' / ' + layout.vbH;
      applyTransform();
      bindDeskEvents();
    }

    /** Hanya perbarui warna/teks status meja yang sudah tergambar, tanpa menggambar ulang (hindari kedip & reset pan/zoom). */
    function refreshStatuses() {
      if (!zone) return;
      const desks = allDesks.filter(d => d.zone === zone);
      desks.forEach(d => {
        const g = mapEl.querySelector('.dmark[data-id="' + d.id + '"]');
        if (!g) return;
        g.setAttribute('class', 'dmark s-' + d.status + (d.id === selectedId ? ' sel' : ''));
      });
      if (selectedId) {
        const d = allDesks.find(x => x.id === selectedId);
        if (d) renderPanel(d); else closePanel();
      }
    }

    /* ---------------- panel detail + tombol reservasi ---------------- */
    function statusNote(d) {
      if (d.status === 'available') return d.next_at ? 'Tersedia &middot; booking berikutnya ' + esc(d.next_at) : 'Tersedia sekarang.';
      if (d.status === 'in_use') return 'Dipakai sampai <b class="num" data-countdown="' + d.ends_at + '"></b> lagi.';
      if (d.status === 'almost') return 'Hampir selesai, sisa <b class="num" data-short data-countdown="' + d.ends_at + '"></b>.';
      return d.pending ? 'Menunggu pengunjung check-in.' : 'Dibooking mulai ' + esc(d.starts_at) + '.';
    }

    function panelBody(d) {
      const short = d.code.replace(/^[A-Z]+-|^MEJA\s*/i, '');
      return (
        '<button type="button" class="icon-btn sheet-close no-print" aria-label="Tutup">' +
          '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>' +
        '</button>' +
        '<div class="sheet-handle no-print"></div>' +
        '<div class="dp-head">' +
          '<div class="dp-ico s-' + d.status + '"><span class="dot ' + d.status + '"></span></div>' +
          '<div><h3>Meja ' + esc(short) + '</h3><span class="muted">' + esc(d.zone) + '</span></div>' +
        '</div>' +
        '<span class="badge badge-' + (d.status === 'in_use' || d.status === 'almost' ? 'active' : d.status === 'booked' ? 'booked' : 'on') + '" style="margin:.5rem 0 .8rem;display:inline-flex">' + LABEL[d.status] + '</span>' +
        '<dl class="detail">' +
          '<dt>Kapasitas</dt><dd>' + d.capacity + ' orang</dd>' +
          '<dt>Status</dt><dd>' + statusNote(d) + '</dd>' +
          '<dt>Jam buka hari ini</dt><dd>' + (d.closed ? esc(d.closed) : d.hours ? esc(d.hours) : '-') + '</dd>' +
        '</dl>' +
        '<a class="btn block" style="margin-top:1rem" href="' + bookUrl + '?desk=' + d.id + '">' +
          '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>' +
          ' Reservasi Meja</a>'
      );
    }

    function renderPanel(d) {
      panelEl.innerHTML = panelBody(d);
      panelEl.querySelector('.sheet-close').addEventListener('click', closePanel);
    }

    function openPanel(id) {
      const d = allDesks.find(x => x.id === id);
      if (!d) return;
      selectedId = id;
      mapEl.querySelectorAll('.dmark.sel').forEach(n => n.classList.remove('sel'));
      const g = mapEl.querySelector('.dmark[data-id="' + id + '"]');
      if (g) g.classList.add('sel');
      renderPanel(d);
      root.classList.add('sheet-open');
    }

    function closePanel() {
      selectedId = null;
      root.classList.remove('sheet-open');
      mapEl.querySelectorAll('.dmark.sel').forEach(n => n.classList.remove('sel'));
      panelEl.innerHTML = '<div class="dp-empty muted"><p>Klik atau ketuk salah satu meja pada denah untuk melihat detail dan memesannya.</p></div>';
    }
    scrimEl.addEventListener('click', closePanel);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closePanel(); });

    function bindDeskEvents() {
      mapEl.querySelectorAll('.dmark').forEach(g => {
        g.addEventListener('click', () => openPanel(parseInt(g.dataset.id, 10)));
        g.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openPanel(parseInt(g.dataset.id, 10)); } });
      });
    }

    /* ---------------- pan & zoom ---------------- */
    function applyTransform() {
      const svg = mapEl.querySelector('.room-svg');
      if (svg) svg.style.transform = 'translate(' + view.tx + 'px,' + view.ty + 'px) scale(' + view.scale + ')';
    }
    function clamp(v, min, max) { return Math.max(min, Math.min(max, v)); }
    function resetView() { view = { scale: 1, tx: 0, ty: 0 }; }
    // Cegah konten digeser sampai hilang total dari area yang terlihat.
    function clampPan(rect) {
      const minTx = rect.width * (1 - view.scale), minTy = rect.height * (1 - view.scale);
      view.tx = clamp(view.tx, Math.min(0, minTx), 0);
      view.ty = clamp(view.ty, Math.min(0, minTy), 0);
    }
    function setZoom(next, cx, cy) {
      next = clamp(next, 1, 3);
      const rect = wrapEl.getBoundingClientRect();
      const ox = (cx == null ? rect.width / 2 : cx - rect.left);
      const oy = (cy == null ? rect.height / 2 : cy - rect.top);
      const k = next / view.scale;
      view.tx = ox - (ox - view.tx) * k;
      view.ty = oy - (oy - view.ty) * k;
      view.scale = next;
      if (view.scale === 1) { view.tx = 0; view.ty = 0; } else { clampPan(rect); }
      applyTransform();
    }

    root.querySelector('.map-zoom').addEventListener('click', e => {
      const btn = e.target.closest('button'); if (!btn) return;
      setZoom(view.scale + (btn.dataset.zoom === 'in' ? 0.5 : -0.5));
    });

    wrapEl.addEventListener('wheel', e => {
      e.preventDefault();
      setZoom(view.scale + (e.deltaY < 0 ? 0.3 : -0.3), e.clientX, e.clientY);
    }, { passive: false });

    const pointers = new Map();
    wrapEl.addEventListener('pointerdown', e => {
      if (e.target.closest('.dmark') && pointers.size === 0) { /* biarkan klik meja jalan dulu */ }
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      wrapEl.setPointerCapture(e.pointerId);
      if (pointers.size === 1) {
        dragging = { x: e.clientX, y: e.clientY, tx: view.tx, ty: view.ty };
      } else if (pointers.size === 2) {
        dragging = null;
        const pts = [...pointers.values()];
        pinch = { dist: Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y), scale: view.scale };
      }
    });
    wrapEl.addEventListener('pointermove', e => {
      if (!pointers.has(e.pointerId)) return;
      pointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
      if (pointers.size === 2 && pinch) {
        const pts = [...pointers.values()];
        const dist = Math.hypot(pts[0].x - pts[1].x, pts[0].y - pts[1].y);
        const cx = (pts[0].x + pts[1].x) / 2, cy = (pts[0].y + pts[1].y) / 2;
        setZoom(pinch.scale * (dist / pinch.dist), cx, cy);
      } else if (dragging && view.scale > 1) {
        // geser hanya berlaku saat sudah di-zoom; di tampilan pas (skala 1) ruangan sudah pas penuh, tak perlu digeser
        view.tx = dragging.tx + (e.clientX - dragging.x);
        view.ty = dragging.ty + (e.clientY - dragging.y);
        clampPan(wrapEl.getBoundingClientRect());
        applyTransform();
      }
    });
    function endPointer(e) {
      pointers.delete(e.pointerId);
      if (pointers.size < 2) pinch = null;
      if (pointers.size === 0) dragging = null;
    }
    wrapEl.addEventListener('pointerup', endPointer);
    wrapEl.addEventListener('pointercancel', endPointer);
    wrapEl.addEventListener('pointerleave', endPointer);

    /* ---------------- ambil data & polling ---------------- */
    function applyPayload(payload) {
      if (window.setServerTime) setServerTime(payload.server_time);
      allDesks = payload.desks;
      if (!zone || !zones.includes(zone)) zone = zones[0] || null;
      renderTabs();
      renderMap();
    }

    async function load() {
      try {
        const r = await fetch(cfg.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) return;
        const payload = await r.json();
        if (window.setServerTime) setServerTime(payload.server_time);
        allDesks = payload.desks;
        refreshStatuses();
        renderTabs();
      } catch (e) { /* koneksi putus sebentar: biarkan tampilan terakhir */ }
    }

    applyPayload(cfg.initial);
    closePanel();
    setInterval(load, cfg.interval || 10000);
  };
})();
