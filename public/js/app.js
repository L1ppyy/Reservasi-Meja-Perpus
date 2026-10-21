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

  function renderBoard(el, payload, opts) {
    setServerTime(payload.server_time);
    const groups = {};
    payload.desks.forEach(d => (groups[d.zone] = groups[d.zone] || []).push(d));
    const html = Object.keys(groups).map(z =>
      '<h3 class="zone">' + esc(z) + ' <span class="count">' + groups[z].length + ' meja</span></h3>' +
      '<div class="desk-grid stagger">' + groups[z].map(d => deskCard(d, opts)).join('') + '</div>').join('');
    el.innerHTML = html || '<div class="empty">Belum ada meja aktif.</div>';
    tick();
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
    const load = async () => {
      try {
        const r = await fetch(cfg.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (r.ok) renderer(cfg.el, await r.json(), cfg);
      } catch (e) { /* jaringan putus: pakai data terakhir */ }
    };
    setInterval(load, cfg.interval || 10000);
    if (!cfg.initial) load();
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
      try { new Notification('Perpustakaan Kota Bogor', { body: msg }); } catch (e) {}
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

  async function pollMine() {
    try {
      const r = await fetch(document.body.dataset.apiMine || '/api/my-active', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!r.ok) return;
      const j = await r.json();
      setServerTime(j.server_time);
      checkNotify();          // pastikan notifikasi "habis" sempat terkirim sebelum data diganti
      active = j.active;
      updateBar();
    } catch (e) {}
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
      pollMine();
      setInterval(pollMine, 20000);
      const nb = document.getElementById('sp-notif');
      if (nb) nb.addEventListener('click', () => Notification.requestPermission().then(updateBar));
    }
  });
})();
