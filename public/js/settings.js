/* Menu Pengaturan: interaksi kecil di sisi browser. Tiap bagian hanya aktif bila elemennya ada di halaman. */
(function () {
  'use strict';

  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

  // Pilihan pengguna disimpan di browser. Kunci yang sama dibaca app.js (prefOff) saat pengingat muncul.
  const pref = {
    get(key) { try { return localStorage.getItem('libra.pref.' + key); } catch (e) { return null; } },
    set(key, val) { try { localStorage.setItem('libra.pref.' + key, val); } catch (e) {} },
  };

  /* ---------- tombol tampilkan / sembunyikan password ---------- */
  $$('[data-toggle-pw]').forEach(btn => {
    const input = $('input', btn.parentElement);
    if (!input) return;
    btn.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
      btn.setAttribute('aria-pressed', String(show));
    });
  });

  /* ---------- indikator kekuatan password ---------- */
  const pw = $('#password'), bar = $('#strength-bar'), label = $('#strength-label');
  if (pw && bar && label) {
    const LEVELS = [
      { w: '15%', color: 'var(--busy)', text: 'Terlalu pendek (minimal 8 karakter)' },
      { w: '35%', color: 'var(--busy)', text: 'Lemah' },
      { w: '65%', color: 'var(--warn)', text: 'Cukup' },
      { w: '100%', color: 'var(--ok)', text: 'Kuat' },
    ];
    pw.addEventListener('input', () => {
      const v = pw.value;
      if (!v) { bar.style.width = '0'; label.textContent = ''; return; }
      let score = 0;
      if (v.length >= 8) score++;
      if (v.length >= 12) score++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v)) score++;
      const lvl = v.length < 8 ? LEVELS[0] : score <= 2 ? LEVELS[1] : score === 3 ? LEVELS[2] : LEVELS[3];
      bar.style.width = lvl.w;
      bar.style.background = lvl.color;
      label.textContent = lvl.text;
    });
  }

  /* ---------- profil: kolom password muncul saat email diubah ---------- */
  const form = $('#profile-form');
  if (form) {
    const email = $('#email', form), box = $('#email-confirm', form);
    const pwInput = box && $('input[name="current_password"]', box);
    const original = (form.dataset.email || '').trim().toLowerCase();
    const keep = box && !box.hidden;   // tetap terlihat bila server mengembalikan galat password
    const sync = () => {
      const changed = email.value.trim().toLowerCase() !== original;
      box.hidden = !(changed || keep);
      if (pwInput) pwInput.required = changed;
    };
    if (email && box) { email.addEventListener('input', sync); sync(); }
  }

  /* ---------- bantuan: pencarian FAQ ---------- */
  const search = $('#faq-search');
  if (search) {
    const items = $$('details.faq'), groups = $$('.faq-group'), empty = $('#faq-empty');
    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      let shown = 0;
      items.forEach(d => {
        const hit = !q || d.textContent.toLowerCase().includes(q);
        d.hidden = !hit;
        d.open = !!q && hit;           // saat mencari, jawaban yang cocok langsung terbuka
        if (hit) shown++;
      });
      groups.forEach(g => { g.hidden = !g.querySelector('details.faq:not([hidden])'); });
      if (empty) empty.hidden = shown !== 0;
    });
  }

  /* ---------- notifikasi: izin browser, suara, getar ---------- */
  const status = $('#np-status');
  if (status) {
    const enableBtn = $('#np-enable'), blocked = $('#np-blocked');
    const supported = 'Notification' in window;

    function renderPermission() {
      enableBtn.hidden = true;
      blocked.hidden = true;
      status.className = 'status-pill';
      if (!supported) {
        status.textContent = 'Tidak didukung browser ini';
      } else if (Notification.permission === 'granted') {
        status.textContent = 'Aktif';
        status.classList.add('ok');
      } else if (Notification.permission === 'denied') {
        status.textContent = 'Diblokir';
        status.classList.add('bad');
        blocked.hidden = false;
      } else {
        status.textContent = 'Belum diaktifkan';
        enableBtn.hidden = false;
      }
    }
    enableBtn.addEventListener('click', () => {
      Promise.resolve(Notification.requestPermission()).then(renderPermission);
    });
    renderPermission();

    [['sound', '#pref-sound'], ['vibrate', '#pref-vibrate']].forEach(([key, sel]) => {
      const el = $(sel);
      if (!el) return;
      el.checked = pref.get(key) !== 'off';
      el.addEventListener('change', () => pref.set(key, el.checked ? 'on' : 'off'));
    });
    if (!('vibrate' in navigator)) { const row = $('#row-vibrate'); if (row) row.hidden = true; }

    function playBeep() {
      try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        const ctx = new Ctx(), o = ctx.createOscillator(), g = ctx.createGain();
        o.connect(g); g.connect(ctx.destination);
        o.frequency.value = 880; g.gain.value = 0.08;
        o.start(); setTimeout(() => { o.stop(); ctx.close(); }, 350);
        return true;
      } catch (e) { return false; }
    }

    $('#np-test').addEventListener('click', () => {
      const done = [];
      if (pref.get('sound') !== 'off' && playBeep()) done.push('suara');
      if ('vibrate' in navigator && pref.get('vibrate') !== 'off' && navigator.vibrate([200, 100, 200])) done.push('getar');
      if (supported && Notification.permission === 'granted') {
        try { new Notification('Perpustakaan & GaleriKota Bogor', { body: 'Ini contoh pengingat dari Libra Seat.' }); done.push('notifikasi'); } catch (e) {}
      }
      $('#np-test-msg').textContent = done.length
        ? 'Pengingat contoh dikirim: ' + done.join(', ') + '.'
        : 'Semua jenis pengingat sedang dimatikan.';
    });
  }
})();
