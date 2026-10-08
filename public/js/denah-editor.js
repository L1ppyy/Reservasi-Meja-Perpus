/* Editor denah (admin): geser meja & objek ruangan, ubah ukuran, tambah/hapus objek, simpan.
   Membutuhkan denah.js (window.DenahShapes). */
(function () {
  'use strict';

  const S = window.DenahShapes;
  const esc = S.esc;
  const SNAP = 5;
  const snap = v => Math.round(v / SNAP) * SNAP;
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

  // ukuran & label awal untuk objek baru
  const NEW_ITEM = {
    rak:     { w: 40,  h: 120, label: 'RAK BUKU' },
    area:    { w: 100, h: 40,  label: '' },
    bulat:   { w: 100, h: 100, label: '' },
    kursi:   { w: 40,  h: 40,  label: '' },
    pintu:   { w: 100, h: 8,   label: 'PINTU MASUK' },
    jendela: { w: 150, h: 8,   label: 'JENDELA' },
  };

  window.initDenahEditor = function (cfg) {
    const root = cfg.el;
    let zi = 0, sel = null, drag = null, dirty = false, uid = 0;

    const desks = cfg.desks.map(d => ({ id: d.id, code: d.code, label: d.name, zone: d.zone, x: d.pos_x, y: d.pos_y, w: d.width, h: d.height }));
    const items = cfg.items.map(i => ({ uid: ++uid, zone: i.zone, type: i.type, label: i.label || '', x: +i.x, y: +i.y, w: +i.w, h: +i.h }));

    root.innerHTML =
      '<div class="map-tabs"></div>' +
      '<div class="edit-grid">' +
        '<div class="map-scroll map-edit"></div>' +
        '<aside class="edit-panel card"></aside>' +
      '</div>';
    const tabs = root.querySelector('.map-tabs');
    const canvas = root.querySelector('.map-edit');
    const panel = root.querySelector('.edit-panel');

    const zone = () => cfg.zones[zi];
    const placed = d => d.x != null && d.y != null && d.w && d.h;
    const current = () => !sel ? null : (sel.k === 'd' ? desks.find(d => d.id === sel.key) : items.find(i => i.uid === sel.key));
    const markDirty = () => { dirty = true; const m = panel.querySelector('.save-msg'); if (m) m.textContent = 'Ada perubahan yang belum disimpan.'; };

    /* ---------- gambar ---------- */
    function renderTabs() {
      tabs.innerHTML = cfg.zones.map((z, i) =>
        '<button type="button" data-z="' + i + '" class="' + (i === zi ? 'on' : '') + '">' + esc(z.name) +
        '<small>' + desks.filter(d => d.zone === z.name && placed(d)).length + '/' + desks.filter(d => d.zone === z.name).length + ' meja</small></button>').join('');
    }

    function renderCanvas() {
      const z = zone(), cur = current();
      let svg = '<svg viewBox="0 0 ' + z.w + ' ' + z.h + '">' + S.roomSvg(z);
      items.filter(i => i.zone === z.name).forEach(i => { svg += S.itemSvg(i, 'data-k="i" data-key="' + i.uid + '"'); });
      desks.filter(d => d.zone === z.name && placed(d)).forEach(d => { svg += S.deskSvg(d, 'edit', 'data-k="d" data-key="' + d.id + '"'); });
      if (cur && cur.zone === z.name && placed(cur)) {
        svg += '<rect class="sel-box" x="' + cur.x + '" y="' + cur.y + '" width="' + cur.w + '" height="' + cur.h + '"/>' +
          '<rect class="handle" data-handle="1" x="' + (cur.x + cur.w - 7) + '" y="' + (cur.y + cur.h - 7) + '" width="14" height="14"/>';
      }
      canvas.innerHTML = svg + '</svg>';
    }

    function renderPanel() {
      const cur = current(), z = zone();
      let h = '';
      if (!cur) {
        h += '<h3>Editor denah</h3><p class="muted">Klik meja atau objek di denah. <b>Seret</b> untuk memindah, tarik <b>kotak kecil di sudut kanan-bawah</b> untuk mengubah ukuran.</p>';
      } else if (sel.k === 'd') {
        h += '<h3>' + esc(cur.label) + ' <small class="muted">' + esc(cur.code) + '</small></h3>' + numFields(cur) +
          '<button type="button" class="btn sm ghost" data-act="unplace">Lepas dari denah</button>';
      } else {
        h += '<h3>Objek denah</h3><label>Tulisan<input type="text" maxlength="40" data-f="label" value="' + esc(cur.label) + '"></label>' +
          '<label>Jenis<select data-f="type">' + Object.keys(cfg.types).map(t =>
            '<option value="' + t + '"' + (t === cur.type ? ' selected' : '') + '>' + esc(cfg.types[t]) + '</option>').join('') + '</select></label>' +
          numFields(cur) + '<button type="button" class="btn sm danger" data-act="remove">Hapus objek</button>';
      }

      const loose = desks.filter(d => d.zone === z.name && !placed(d));
      h += '<hr><h4>Meja belum ditempatkan</h4>' + (loose.length
        ? loose.map(d => '<button type="button" class="btn sm ghost" data-place="' + d.id + '">+ ' + esc(d.label) + ' (' + esc(d.code) + ')</button>').join(' ')
        : '<p class="muted"><small>Semua meja ruang ini sudah ada di denah.</small></p>');

      h += '<hr><h4>Tambah objek</h4><div class="row"><select data-new>' + Object.keys(cfg.types).map(t =>
        '<option value="' + t + '">' + esc(cfg.types[t]) + '</option>').join('') + '</select>' +
        '<button type="button" class="btn sm" data-act="add">Tambah</button></div>';

      h += '<hr><button type="button" class="btn" data-act="save">💾 Simpan denah</button><p class="save-msg muted"><small>' +
        (dirty ? 'Ada perubahan yang belum disimpan.' : '') + '</small></p>';
      panel.innerHTML = h;
    }

    const numFields = c => '<div class="num-grid">' + ['x', 'y', 'w', 'h'].map(f =>
      '<label>' + { x: 'Kiri (X)', y: 'Atas (Y)', w: 'Lebar', h: 'Tinggi' }[f] + '<input type="number" step="5" data-f="' + f + '" value="' + c[f] + '"></label>').join('') + '</div>';

    const syncFields = () => {
      const c = current();
      if (!c) return;
      ['x', 'y', 'w', 'h'].forEach(f => { const i = panel.querySelector('input[data-f="' + f + '"]'); if (i) i.value = c[f]; });
    };

    function renderAll() { renderTabs(); renderCanvas(); renderPanel(); }
    function select(k, key) { sel = k ? { k, key } : null; renderCanvas(); renderPanel(); }

    /* ---------- seret & ubah ukuran ---------- */
    function point(e) {
      const svg = canvas.querySelector('svg');
      const p = svg.createSVGPoint();
      p.x = e.clientX; p.y = e.clientY;
      return p.matrixTransform(svg.getScreenCTM().inverse());
    }

    canvas.addEventListener('pointerdown', e => {
      if (!canvas.querySelector('svg')) return;
      const handle = e.target.closest('[data-handle]');
      const g = e.target.closest('[data-k]');
      if (handle && current()) {
        drag = { mode: 'resize' };
      } else if (g) {
        const k = g.dataset.k, key = +g.dataset.key;
        if (!sel || sel.k !== k || sel.key !== key) select(k, key);
        const c = current(), p = point(e);
        drag = { mode: 'move', ox: p.x - c.x, oy: p.y - c.y };
      } else {
        select(null);
        return;
      }
      canvas.setPointerCapture(e.pointerId);
      e.preventDefault();
    });

    canvas.addEventListener('pointermove', e => {
      if (!drag) return;
      const c = current(), z = zone(), p = point(e);
      if (drag.mode === 'move') {
        c.x = clamp(snap(p.x - drag.ox), 0, Math.max(0, z.w - c.w));
        c.y = clamp(snap(p.y - drag.oy), 0, Math.max(0, z.h - c.h));
      } else {
        c.w = clamp(snap(p.x - c.x), 4, z.w - c.x);
        c.h = clamp(snap(p.y - c.y), 4, z.h - c.y);
      }
      markDirty(); renderCanvas(); syncFields();
    });
    const endDrag = () => { drag = null; };
    canvas.addEventListener('pointerup', endDrag);
    canvas.addEventListener('pointercancel', endDrag);

    /* ---------- panel & tab ---------- */
    tabs.addEventListener('click', e => {
      const b = e.target.closest('button[data-z]');
      if (!b) return;
      zi = +b.dataset.z; sel = null; renderAll();
    });

    panel.addEventListener('input', e => {
      const f = e.target.dataset.f, c = current();
      if (!f || !c) return;
      if (f === 'label' || f === 'type') c[f] = e.target.value;
      else { const v = parseInt(e.target.value, 10); if (isNaN(v)) return; c[f] = clamp(v, 0, 3000); }
      markDirty(); renderCanvas();
    });

    panel.addEventListener('click', e => {
      const place = e.target.closest('[data-place]');
      if (place) {
        const d = desks.find(x => x.id === +place.dataset.place);
        Object.assign(d, { x: 20, y: 20, w: 45, h: 45 });
        markDirty(); select('d', d.id);
        return;
      }
      const act = e.target.closest('[data-act]');
      if (!act) return;
      const c = current();
      switch (act.dataset.act) {
        case 'unplace': Object.assign(c, { x: null, y: null, w: null, h: null }); markDirty(); sel = null; renderCanvas(); renderPanel(); break;
        case 'remove': items.splice(items.indexOf(c), 1); markDirty(); sel = null; renderAll(); break;
        case 'add': {
          const t = panel.querySelector('[data-new]').value, d = NEW_ITEM[t];
          const it = { uid: ++uid, zone: zone().name, type: t, label: d.label, x: 30, y: 30, w: d.w, h: d.h };
          items.push(it); markDirty(); select('i', it.uid); break;
        }
        case 'save': save(); break;
      }
    });

    /* ---------- simpan ---------- */
    async function save() {
      const msg = panel.querySelector('.save-msg');
      msg.textContent = 'Menyimpan…';
      try {
        const r = await fetch(cfg.saveUrl, {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
          body: JSON.stringify({
            desks: desks.map(d => ({ id: d.id, x: placed(d) ? d.x : null, y: placed(d) ? d.y : null, w: placed(d) ? d.w : null, h: placed(d) ? d.h : null })),
            items: items.map(i => ({ zone: i.zone, type: i.type, label: i.label || null, x: i.x, y: i.y, w: i.w, h: i.h })),
          }),
        });
        const j = await r.json().catch(() => ({}));
        if (r.ok) { dirty = false; msg.innerHTML = '<small>✅ ' + esc(j.message || 'Tersimpan.') + '</small>'; }
        else msg.innerHTML = '<small style="color:var(--busy)">❌ ' + esc(j.message || 'Gagal menyimpan (' + r.status + ').') + '</small>';
      } catch (err) {
        msg.innerHTML = '<small style="color:var(--busy)">❌ Koneksi terputus. Coba lagi.</small>';
      }
    }

    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    renderAll();
  };
})();
