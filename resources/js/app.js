import './bootstrap';

/* Libra Seat — Perpustakaan Kota Bogor
   Countdown, polling status meja, notifikasi, dan util UI kecil. */
(function () {
  'use strict';

  const pad = n => String(n).padStart(2, '0');
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  /* ---------- waktu server (agar countdown akurat walau jam perangkat salah) ---------- */
  let offset = 0;
  window.setServerTime = iso => { if (iso) offset = new Date(iso).getTime() - Date.now(); };
  const nowMs = () => Date.now() + offset;
  if (document.body.dataset.serverTime) setServerTime(document.body.dataset.serverTime);

  function fmt(sec, short) {
    sec = Math.max(0, Math.floor(sec));
    const h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60), s = sec % 60;
    return (short && h === 0) ? pad(m) + ':' + pad(s) : pad(h) + ':' + pad(m) + ':' + pad(s);
  }

  /* ---------- tick 1 detik: semua elemen [data-countdown] ---------- */
  function tick() {
    document.querySelectorAll('[data-countdown]').forEach(el => {
      const rem = (new Date(el.dataset.countdown).getTime() - nowMs()) / 1000;
      el.textContent = fmt(rem, el.hasAttribute('data-short'));
      if (el.classList.contains('big-count')) {
        el.classList.toggle('warn', rem <= 900 && rem > 300);
        el.classList.toggle('danger', rem <= 300);
      }
    });
    // demo statis di halaman login (angka mundur dekoratif, tidak terhubung ke server)
    document.querySelectorAll('[data-demo-seconds]').forEach(el => {
      let left = parseInt(el.dataset.demoSeconds, 10);
      if (isNaN(left)) return;
      left -= 1; if (left < 0) left = parseInt(el.dataset.demoReset || el.dataset.demoSeconds, 10);
      el.dataset.demoReset = el.dataset.demoSeconds;
      el.dataset.demoSeconds = left;
      el.textContent = fmt(left, true);
    });
    checkNotify();
    updateBar();
  }

  /* ---------- papan status meja (denah pengunjung & monitoring admin) ---------- */
  const ICON = { available: '🟢', in_use: '🔴', booked: '🔵', almost: '🟡' };
  const LABEL = { available: 'Tersedia', in_use: 'Sedang digunakan', booked: 'Sudah dibooking', almost: 'Hampir selesai' };

  function deskCard(d, opts) {
    let info;
    if (d.status === 'available') info = d.next_at ? 'Booking berikutnya ' + esc(d.next_at) : 'Siap dipakai';
    else if (d.status === 'in_use') info = 'Sisa <b class="num" data-countdown="' + d.ends_at + '"></b>';
    else if (d.status === 'almost') info = 'Sisa <b class="num" data-short data-countdown="' + d.ends_at + '"></b>';
    else info = d.pending ? 'Menunggu check-in (' + esc(d.starts_at) + ')' : 'Booking ' + esc(d.starts_at);

    return '<a class="desk s-' + d.status + '" href="' + opts.bookUrl + '?desk=' + d.id + '" title="Klik untuk booking meja ini">' +
      '<div class="code"><span>' + esc(d.code) + '</span><span class="dot ' + d.status + '"></span></div>' +
      '<div class="info"><strong>' + LABEL[d.status] + '</strong>' + info + '</div>' +
      '<div class="cap">👤 ' + esc(d.capacity) + ' orang</div></a>';
  }

  /* [RUANGAN] Denah pengunjung: pilih ruangan dulu. Setelah dipilih, kartu ruangan mengecil menjadi
     bar yang menempel di atas, sehingga meja mendapat seluruh layar dan pindah ruangan cukup satu ketukan. */
  const ROOM_ICONS = {
    baca: '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    referensi: '<path d="m16 6 4 14"/><path d="M12 6v14"/><path d="M8 8v12"/><path d="M4 4v16"/>',
    multimedia: '<path d="m10 7 5 3-5 3Z"/><rect width="20" height="14" x="2" y="3" rx="2"/><path d="M12 17v4"/><path d="M8 21h8"/>',
    grid: '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
    arrow: '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
  };
  const roomIcon = (kind, size) => '<svg class="ico" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + ROOM_ICONS[kind] + '</svg>';
  const roomKind = z => /multimedia/i.test(z) ? 'multimedia' : /referensi/i.test(z) ? 'referensi' : 'baca';

  function roomName(z) {
    const m = /^(Ruang Baca|Ruang)\s+(.+)$/.exec(z);
    return m ? { kicker: m[1], name: m[2] } : { kicker: '', name: z };
  }

  // Tingkat ketersediaan satu ruangan: penuh / terbatas (seperempat atau kurang) / tersedia
  function roomLevel(free, n) {
    if (free === 0) return { cls: 'full', text: 'Penuh' };
    if (free / n <= 0.25) return { cls: 'few', text: 'Terbatas' };
    return { cls: 'ok', text: 'Tersedia' };
  }

  // Tinggi bar yang sudah menempel di atas halaman (navbar), agar bar ruangan berhenti tepat di bawahnya
  function stickyOffset() {
    let h = 0;
    document.querySelectorAll('.mnav, .mobilebar').forEach(n => {
      const st = getComputedStyle(n);
      if (st.display !== 'none' && (st.position === 'sticky' || st.position === 'fixed')) h = Math.max(h, n.offsetHeight);
    });
    return h;
  }

  function renderBoard(el, payload, opts, fromClick) {
    setServerTime(payload.server_time);
    el._payload = payload; el._opts = opts;

    const groups = {};
    payload.desks.forEach(d => (groups[d.zone] = groups[d.zone] || []).push(d));
    const zones = Object.keys(groups);
    if (!zones.length) { el.innerHTML = '<div class="empty">Belum ada meja aktif.</div>'; tick(); return; }

    // Ruangan terpilih bertahan antar-penyegaran otomatis (el.dataset) dan di alamat (?ruang=).
    if (el.dataset.room === undefined) {
      const q = new URLSearchParams(location.search).get('ruang');
      el.dataset.room = q && groups[q] ? q : '';
    }
    const cur = groups[el.dataset.room] ? el.dataset.room : '';
    const animate = fromClick || el._animatedRoom !== cur;   // animasi masuk hanya saat berpindah tampilan, bukan tiap penyegaran 10 detik
    el._animatedRoom = cur;

    const stat = z => {
      const ds = groups[z], n = ds.length, free = ds.filter(d => d.status === 'available').length;
      return { ds, n, free, lv: roomLevel(free, n), nm: roomName(z) };
    };

    let html;
    if (!cur) {
      // Tampilan awal: kartu ruangan besar dengan "mini denah" (satu kotak kecil per meja, berwarna sesuai status)
      html = '<div class="room-picker' + (animate ? ' stagger' : '') + '" role="group" aria-label="Pilih ruangan">' + zones.map(z => {
        const s = stat(z);
        return '<button type="button" class="room-card lv-' + s.lv.cls + '" data-room="' + esc(z) + '" aria-label="' + esc(z) + ', ' + s.free + ' dari ' + s.n + ' meja kosong">' +
          '<span class="rc-top"><span class="rc-ico">' + roomIcon(roomKind(z), 22) + '</span><span class="rc-badge">' + s.lv.text + '</span></span>' +
          '<span class="rc-kicker">' + esc(s.nm.kicker) + '</span>' +
          '<span class="rc-name">' + esc(s.nm.name) + '</span>' +
          '<span class="rc-free"><b>' + s.free + '</b><em>meja kosong<small>dari ' + s.n + ' meja</small></em></span>' +
          '<span class="rc-dots" aria-hidden="true">' + s.ds.map(d => '<i class="s-' + d.status + '"></i>').join('') + '</span>' +
          '<span class="rc-go">Lihat meja ' + roomIcon('arrow', 16) + '</span></button>';
      }).join('') + '</div>';

    } else {
      // Ruangan sudah dipilih: bar ringkas yang menempel + meja ruangan itu saja
      const isReference = /referensi/i.test(cur);
      const currentDesks = isReference
        ? groups[cur].slice().sort((a, b) => a.code.localeCompare(b.code))
        : groups[cur];

      const deskLayout = isReference
        ? '<div class="reference-table-layout' + (animate ? ' stagger' : '') + '">' +
          currentDesks.slice(0, 4).map(d => deskCard(d, opts)).join('') +
          '<div class="reference-table-center" role="img" aria-label="Meja panjang">MEJA PANJANG</div>' +
          currentDesks.slice(4).map(d => deskCard(d, opts)).join('') +
          '</div>'
        : '<div class="desk-grid' + (animate ? ' stagger' : '') + '">' +
          currentDesks.map(d => deskCard(d, opts)).join('') +
          '</div>';

      html = '<div class="room-bar"><button type="button" class="room-all" data-room="" aria-label="Semua ruangan">' + roomIcon('grid', 16) + '<span>Semua ruangan</span></button>' +
        '<div class="room-chips" role="group" aria-label="Pilih ruangan">' + zones.map(z => {
          const s = stat(z);
          return '<button type="button" class="room-chip' + (z === cur ? ' on' : '') + '" data-room="' + esc(z) + '" aria-pressed="' + (z === cur) + '" aria-label="' + esc(z) + ', ' + s.free + ' meja kosong">' +
            roomIcon(roomKind(z), 16) + '<span class="ch-name">' + esc(s.nm.name) + '</span><span class="ch-free lv-' + s.lv.cls + '">' + s.free + '</span></button>';
        }).join('') + '</div></div>' +
        '<h3 class="zone">' + esc(cur) + ' <span class="count">' + currentDesks.length + (isReference ? ' kursi' : ' meja') + '</span></h3>' +
        deskLayout;
    }
    el.innerHTML = html;

    const bar = el.querySelector('.room-bar');
    if (bar) {
      bar.style.top = stickyOffset() + 'px';
      const chips = bar.querySelector('.room-chips'), on = bar.querySelector('.room-chip.on');
      if (chips && on) {   // chip aktif di tengah daftar (dihitung dari posisi tampil, bukan offsetLeft)
        const cr = chips.getBoundingClientRect(), or = on.getBoundingClientRect();
        chips.scrollLeft += (or.left - cr.left) - (cr.width - or.width) / 2;
      }
    }

    if (!el._roomBound) {
      el._roomBound = true;
      el.addEventListener('click', e => {
        const btn = e.target.closest('.room-card, .room-chip, .room-all');
        if (!btn || !el.contains(btn)) return;
        el.dataset.room = btn.dataset.room || '';
        try {
          const u = new URL(location.href);
          if (el.dataset.room) u.searchParams.set('ruang', el.dataset.room); else u.searchParams.delete('ruang');
          history.replaceState(null, '', u);
        } catch (err) {}
        renderBoard(el, el._payload, el._opts, true);
      });
    }
    tick();

    // Setelah berpindah ruangan, pastikan judul ruangan terlihat di bawah bar yang menempel
    if (fromClick) {
      const z = el.querySelector('.zone'), b = el.querySelector('.room-bar');
      if (z && b) {
        const limit = stickyOffset() + b.offsetHeight + 8, top = z.getBoundingClientRect().top;
        if (top < limit || top > window.innerHeight * 0.7) window.scrollTo({ top: window.scrollY + top - limit, behavior: 'smooth' });
      }
    }
  }

  function renderMonitor(el, payload) {
    setServerTime(payload.server_time);
    const rows = payload.desks.map(d => {
      let text;
      if (d.status === 'available') text = 'Tersedia' + (d.next_at ? ' · booking berikutnya <b>' + esc(d.next_at) + '</b>' : '');
      else if (d.status === 'in_use') text = 'Digunakan — <b class="num" data-countdown="' + d.ends_at + '"></b>';
      else if (d.status === 'almost') text = 'Hampir selesai — sisa <b class="num" data-short data-countdown="' + d.ends_at + '"></b>';
      else text = d.pending ? 'Menunggu check-in (' + esc(d.starts_at) + ')' : 'Booking ' + esc(d.starts_at);
      return '<div class="mon-row s-' + d.status + '"><b class="c">' + ICON[d.status] + ' ' + esc(d.code.toUpperCase()) + '</b>' +
        '<span class="t">' + text + '</span>' +
        '<span class="muted">' + esc(d.user || '') + '</span></div>';
    }).join('');
    el.innerHTML = rows || '<div class="empty">Belum ada meja aktif.</div>';

    const c = k => payload.desks.filter(d => d.status === k).length;
    const sum = document.getElementById('mon-summary');
    if (sum) sum.innerHTML =
      '<span class="chip">🟢 ' + c('available') + ' Tersedia</span>' +
      '<span class="chip">🔴 ' + c('in_use') + ' Digunakan</span>' +
      '<span class="chip">🟡 ' + c('almost') + ' Hampir selesai</span>' +
      '<span class="chip">🔵 ' + c('booked') + ' Dibooking</span>';
    tick();
  }

window.initBoard = function (cfg) {
    const renderer = cfg.type === 'monitor' ? renderMonitor : renderBoard;

    if (cfg.initial) renderer(cfg.el, cfg.initial, cfg);

    let inFlight = false;
    let intervalId = null;

    const load = async () => {
      if (document.hidden || inFlight) return;

      inFlight = true;

      try {
        const r = await fetch(cfg.url, {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin'
        });

        if (r.ok) renderer(cfg.el, await r.json(), cfg);
      } catch (e) {
        /* jaringan putus: pakai data terakhir */
      } finally {
        inFlight = false;
      }
    };

    const startPolling = () => {
      if (intervalId === null) {
        intervalId = setInterval(load, cfg.interval || 10000);
      }
    };

    const stopPolling = () => {
      if (intervalId !== null) {
        clearInterval(intervalId);
        intervalId = null;
      }
    };

    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stopPolling();
      } else {
        load();
        startPolling();
      }
    });

    if (!document.hidden) {
      startPolling();
      if (!cfg.initial) load();
    }
  };

  /* ---------- notifikasi waktu (15 mnt, 5 mnt, habis) ---------- */
  let active = null;   // {id, desk, end_at, url}
  const THRESHOLDS = [
    { sec: 900, msg: 'Sisa waktu meja Anda 15 menit lagi.', danger: false },
    { sec: 300, msg: 'Sisa waktu meja Anda 5 menit lagi. Siap-siap merapikan barang atau perpanjang waktu.', danger: true },
    { sec: 0,   msg: 'Waktu penggunaan meja telah habis. Terima kasih!', danger: true },
  ];

  function toast(msg, danger) {
    const box = document.getElementById('toasts');
    if (!box) return;
    const t = document.createElement('div');
    t.className = 'toast' + (danger ? ' danger' : '');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(() => { t.style.transition = 'opacity .25s,transform .25s'; t.style.opacity = '0'; t.style.transform = 'translateX(12px)'; setTimeout(() => t.remove(), 260); }, 12000);
  }

  // [PENGATURAN] pilihan pengguna (Pengaturan > Notifikasi), disimpan di browser; 'off' = dimatikan
  function prefOff(key) {
    try { return localStorage.getItem('libra.pref.' + key) === 'off'; } catch (e) { return false; }
  }

  function beep() {
    if (!prefOff('sound')) {
      try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        const ctx = new Ctx(), o = ctx.createOscillator(), g = ctx.createGain();
        o.connect(g); g.connect(ctx.destination);
        o.frequency.value = 880; g.gain.value = 0.08;
        o.start(); setTimeout(() => { o.stop(); ctx.close(); }, 350);
      } catch (e) {}
    }
    if (navigator.vibrate && !prefOff('vibrate')) navigator.vibrate([200, 100, 200]);
  }

  function notify(msg, danger) {
    toast(msg, danger);
    beep();
    if ('Notification' in window && Notification.permission === 'granted') {
      try { new Notification('Perpustakaan & Galeri Kota Bogor', { body: msg }); } catch (e) {}
    }
  }

  function checkNotify() {
    if (!active) return;
    const key = t => 'notif:' + active.id + ':' + active.end_at + ':' + t.sec;   // perpanjangan = jadwal notifikasi baru
    const rem = (new Date(active.end_at).getTime() - nowMs()) / 1000;
    const due = THRESHOLDS.filter(t => rem <= t.sec && !localStorage.getItem(key(t)));
    if (!due.length) return;
    due.forEach(t => localStorage.setItem(key(t), '1'));
    const last = due[due.length - 1];       // hanya tampilkan yang paling mendesak
    notify(last.msg, last.danger);
  }

  /* ---------- pill sesi aktif (semua halaman pengunjung) ---------- */
  function updateBar() {
    const bar = document.getElementById('session-pill');
    if (!bar) return;
    if (!active) { bar.hidden = true; return; }
    const rem = (new Date(active.end_at).getTime() - nowMs()) / 1000;
    if (rem <= -5) { active = null; bar.hidden = true; return; }
    bar.hidden = false;
    bar.classList.toggle('warn', rem > 0 && rem <= 900);
    document.getElementById('sp-desk').textContent = active.desk;
    document.getElementById('sp-time').textContent = fmt(rem);
    document.getElementById('sp-link').href = active.url;
    const nb = document.getElementById('sp-notif');
    if (nb) nb.hidden = !('Notification' in window) || Notification.permission !== 'default';
  }

  let pollMineInFlight = false;

  async function pollMine() {
    if (document.hidden || pollMineInFlight) return;

    pollMineInFlight = true;

    try {
      const r = await fetch(document.body.dataset.apiMine || '/api/my-active', {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });

      if (!r.ok) return;

      const j = await r.json();
      setServerTime(j.server_time);
      checkNotify();          // pastikan notifikasi "habis" sempat terkirim sebelum data diganti
      active = j.active;
      updateBar();
    } catch (e) {
      /* jaringan putus: coba lagi pada polling berikutnya */
    } finally {
      pollMineInFlight = false;
    }
  }

  /* ---------- sidebar admin (mobile) ---------- */
  function initSidebar() {
    const side = document.getElementById('side'), scrim = document.getElementById('scrim');
    const toggles = document.querySelectorAll('[data-side-toggle]');
    if (!side || !toggles.length) return;
    const open = () => { side.classList.add('open'); scrim.classList.add('show'); };
    const close = () => { side.classList.remove('open'); scrim.classList.remove('show'); };
    toggles.forEach(b => b.addEventListener('click', () => side.classList.contains('open') ? close() : open()));
    scrim.addEventListener('click', close);
  }

  /* ---------- ripple halus pada tombol .btn ---------- */
  function initRipple() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('.btn');
      if (!btn) return;
      const r = document.createElement('span');
      const rect = btn.getBoundingClientRect();
      const size = Math.max(rect.width, rect.height);
      r.style.cssText = 'position:absolute;border-radius:50%;pointer-events:none;background:rgba(255,255,255,.35);' +
        'width:' + size + 'px;height:' + size + 'px;left:' + (e.clientX - rect.left - size / 2) + 'px;top:' + (e.clientY - rect.top - size / 2) + 'px;' +
        'transform:scale(0);opacity:1;transition:transform .5s ease,opacity .6s ease';
      if (getComputedStyle(btn).position === 'static') btn.style.position = 'relative';
      btn.style.overflow = 'hidden';
      btn.appendChild(r);
      requestAnimationFrame(() => { r.style.transform = 'scale(1.6)'; r.style.opacity = '0'; });
      setTimeout(() => r.remove(), 650);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    setInterval(tick, 1000);
    tick();
    initSidebar();
    initRipple();

if (document.body.dataset.member === '1') {
      let pollMineIntervalId = null;

      const startMinePolling = () => {
        if (pollMineIntervalId === null) {
          pollMineIntervalId = setInterval(pollMine, 20000);
        }
      };

      const stopMinePolling = () => {
        if (pollMineIntervalId !== null) {
          clearInterval(pollMineIntervalId);
          pollMineIntervalId = null;
        }
      };

      if (!document.hidden) {
        pollMine();
        startMinePolling();
      }

      document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
          stopMinePolling();
        } else {
          pollMine();
          startMinePolling();
        }
      });

      const nb = document.getElementById('sp-notif');
      if (nb) nb.addEventListener('click', () => Notification.requestPermission().then(updateBar));
    }
  });
})();
