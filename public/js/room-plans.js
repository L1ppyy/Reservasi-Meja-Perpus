/* Data denah tiap ruangan — Perpustakaan Kota Bogor.
   Dibuat berdasarkan sketsa denah asli yang diberikan (bukan hasil generate otomatis).

   Cara baca satu ruangan:
   - w, h        : ukuran "kanvas" ruangan ini (satuan bebas, cuma untuk perbandingan posisi)
   - entrance    : posisi & arah label "PINTU MASUK"
   - furniture   : perabot/rak dekoratif (tidak bisa diklik), untuk konteks visual saja
   - desks       : { "KODE_MEJA": {x, y, w, h} } — x,y = pojok kiri-atas meja, w,h = ukuran kotak meja.
                   Kode di sini HARUS sama persis dengan kolom `code` di tabel desks.

   Kalau suatu saat tata letak aslinya berubah (meja dipindah, rak digeser), cukup ubah angka
   x/y di sini — tidak perlu sentuh kode lain. Meja yang kodenya TIDAK ada di daftar `desks`
   (misalnya meja baru yang belum dipetakan) otomatis ditaruh di baris cadangan paling bawah
   ruangan, supaya sistem tidak pernah "kehilangan" meja walau denahnya belum di-update.
*/
window.ROOM_PLANS = {

  'Ruang Baca Saleh Danasmita': {
    w: 420, h: 400,
    entrance: { x: 120, y: 362 },
    furniture: [
      { type: 'shelf', x: 10,  y: 10,  w: 26,  h: 92,  vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 46,  y: 16,  w: 322, h: 14,  vertical: false, label: 'BANGKU KAYU PANJANG' },
      { type: 'shelf', x: 384, y: 10,  w: 26,  h: 92,  vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 98,  y: 128, w: 22,  h: 206, vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 152, y: 128, w: 22,  h: 206, vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 206, y: 128, w: 22,  h: 206, vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 260, y: 128, w: 22,  h: 206, vertical: true,  label: 'RAK BUKU' },
      { type: 'shelf', x: 314, y: 128, w: 22,  h: 206, vertical: true,  label: 'RAK BUKU' },
      { type: 'circle', x: 230, y: 300, r: 52, label: 'TEMPAT DUDUK MELINGKAR' },
      { type: 'box', x: 10,  y: 268, w: 26, h: 96, vertical: true, label: 'PETUGAS' },
      { type: 'box', x: 158, y: 352, w: 58, h: 26, label: 'POJOK BACA' },
      { type: 'box', x: 384, y: 348, w: 26, h: 30, label: 'SOFA MERAH' },
    ],
    desks: {
      'S-09': { x: 10, y: 128, w: 34, h: 32 },
      'S-10': { x: 10, y: 170, w: 34, h: 32 },
      'S-11': { x: 10, y: 212, w: 34, h: 32 },
      'S-12': { x: 10, y: 254, w: 34, h: 32 },
      'S-08': { x: 384, y: 128, w: 26, h: 32 },
      'S-07': { x: 384, y: 170, w: 26, h: 32 },
      'S-06': { x: 384, y: 212, w: 26, h: 32 },
      'S-05': { x: 384, y: 254, w: 26, h: 32 },
      'S-01': { x: 226, y: 352, w: 30, h: 26 },
      'S-02': { x: 262, y: 352, w: 30, h: 26 },
      'S-03': { x: 298, y: 352, w: 30, h: 26 },
      'S-04': { x: 334, y: 352, w: 30, h: 26 },
    },
  },

  'Ruang Baca R.A. Lasminingrat': {
    w: 640, h: 420,
    entrance: { x: 380, y: 382 },
    furniture: [
      { type: 'shelf', x: 212, y: 18,  w: 66,  h: 46,  label: 'RAK BUKU' },
      { type: 'shelf', x: 168, y: 100, w: 24,  h: 236, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 238, y: 100, w: 24,  h: 236, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 308, y: 100, w: 24,  h: 236, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 388, y: 100, w: 24,  h: 236, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 468, y: 100, w: 24,  h: 236, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 262, y: 350, w: 130, h: 22, label: 'RAK BUKU' },
      { type: 'box', x: 582, y: 262, w: 40, h: 90, vertical: true, label: 'PETUGAS' },
      { type: 'box', x: 430, y: 350, w: 50, h: 22, label: 'LOKER' },
      { type: 'box', x: 486, y: 350, w: 50, h: 22, label: 'LOKER' },
    ],
    desks: {
      'L-12': { x: 20,  y: 20,  w: 40, h: 46 },
      'L-11': { x: 66,  y: 20,  w: 40, h: 46 },
      'L-10': { x: 112, y: 20,  w: 40, h: 46 },
      'L-09': { x: 158, y: 20,  w: 40, h: 46 },
      'L-08': { x: 288, y: 20,  w: 40, h: 46 },
      'L-07': { x: 334, y: 20,  w: 40, h: 46 },
      'L-06': { x: 380, y: 20,  w: 40, h: 46 },
      'L-05': { x: 426, y: 20,  w: 40, h: 46 },
      'L-04': { x: 568, y: 70,  w: 40, h: 42 },
      'L-03': { x: 568, y: 128, w: 40, h: 42 },
      'L-02': { x: 568, y: 186, w: 40, h: 42 },
      'L-01': { x: 568, y: 244, w: 40, h: 42 },
      'L-13': { x: 20, y: 100, w: 40, h: 34 },
      'L-14': { x: 20, y: 140, w: 40, h: 34 },
      'L-15': { x: 20, y: 180, w: 40, h: 34 },
      'L-16': { x: 20, y: 220, w: 40, h: 34 },
      'L-17': { x: 20, y: 260, w: 40, h: 34 },
      'L-18': { x: 20, y: 300, w: 40, h: 34 },
      'L-19': { x: 20, y: 340, w: 40, h: 34 },
      'L-20': { x: 92, y: 330, w: 34, h: 40 },
      'L-21': { x: 132, y: 330, w: 34, h: 40 },
    },
  },

  'Ruang Referensi': {
    w: 300, h: 180,
    entrance: { x: 150, y: 166 },
    furniture: [
      { type: 'shelf', x: 20, y: 16,  w: 180, h: 16, label: 'RAK BUKU' },
      { type: 'shelf', x: 16, y: 20,  w: 16,  h: 112, vertical: true, label: 'RAK BUKU' },
      { type: 'shelf', x: 20, y: 140, w: 170, h: 16, label: 'RAK BUKU' },
      { type: 'box', x: 252, y: 66, w: 30, h: 60, vertical: true, label: 'PETUGAS' },
    ],
    desks: {
      'R-01': { x: 86, y: 70, w: 70, h: 36 },
    },
  },

  'Ruang Multimedia': {
    w: 400, h: 270,
    entrance: { x: 190, y: 252 },
    furniture: [
      { type: 'shelf', x: 250, y: 14, w: 110, h: 20, label: 'RAK BUKU' },
      { type: 'box', x: 212, y: 48, w: 22, h: 172, vertical: true, label: 'TV' },
      { type: 'seat-grid', x: 20, y: 50, cell: 28, cols: 3, rows: 5, gap: 6 },
    ],
    desks: {
      'M-03': { x: 250, y: 52,  w: 28, h: 34 },
      'M-02': { x: 250, y: 92,  w: 28, h: 34 },
      'M-01': { x: 250, y: 132, w: 28, h: 34 },
      'M-06': { x: 288, y: 52,  w: 28, h: 34 },
      'M-05': { x: 288, y: 92,  w: 28, h: 34 },
      'M-04': { x: 288, y: 132, w: 28, h: 34 },
    },
  },

};
