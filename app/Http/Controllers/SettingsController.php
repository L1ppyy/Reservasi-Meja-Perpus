<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Menu Pengaturan: profil, keamanan, notifikasi, bantuan. Dipakai pengunjung maupun admin. */
class SettingsController extends Controller
{
    /* ------------------------------------------------------------------
     |  Profil
     | ------------------------------------------------------------------ */

    public function profile(Request $request)
    {
        $user = $request->user();

        return view('settings.profile', [
            'user'          => $user,
            'initials'      => $this->initials($user),
            'roleLabel'     => $user->isAdmin() ? 'Administrator' : 'Pengunjung',
            'memberSince'   => $user->created_at ? $user->created_at->locale('id')->translatedFormat('d F Y') : '-',
            'totalBookings' => $user->bookings()->count(),
            'hasPassword'   => (bool) $user->has_password,
            'loginMethod'   => match (true) {
                !$user->has_password      => 'Google',
                $user->google_id !== null => 'Password & Google',
                default                   => 'Password',
            },
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        // Mengganti email = mengganti jalur pemulihan akun (reset password dikirim ke email),
        // jadi wajib konfirmasi password saat ini.
        $emailChanged = mb_strtolower((string) $request->input('email')) !== mb_strtolower($user->email);

        // Akun yang masuk lewat Google belum punya password untuk dikonfirmasi: buat dulu di Keamanan.
        if ($emailChanged && !$user->has_password) {
            return back()->withInput()->withErrors(['email' => 'Buat password di Pengaturan › Keamanan sebelum mengganti email.']);
        }

        $rules = [
            'name'  => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ];
        if ($emailChanged) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $data = $request->validate($rules, [
            'name.required'                     => 'Nama wajib diisi.',
            'name.max'                          => 'Nama maksimal 100 karakter.',
            'email.required'                    => 'Email wajib diisi.',
            'email.email'                       => 'Format email tidak valid.',
            'email.max'                         => 'Email maksimal 150 karakter.',
            'email.unique'                      => 'Email tersebut sudah dipakai akun lain.',
            'current_password.required'         => 'Masukkan password Anda saat ini untuk mengganti email.',
            'current_password.current_password' => 'Password saat ini salah.',
        ]);

        if ($emailChanged) {
            // Tautan reset password yang masih berlaku untuk email lama harus hangus.
            Password::deleteToken($user);
        }

        $user->forceFill(['name' => $data['name'], 'email' => $data['email']])->save();

        return redirect()->route('settings.profile')->with('success', $emailChanged
            ? 'Profil diperbarui. Email baru Anda akan dipakai untuk reset password.'
            : 'Profil berhasil diperbarui.');
    }

    /* ------------------------------------------------------------------
     |  Keamanan: ganti password & perangkat yang sedang masuk
     | ------------------------------------------------------------------ */

    public function security(Request $request)
    {
        $user     = $request->user();
        $driverOk = config('session.driver') === 'database';   // daftar perangkat butuh sesi di database
        $devices  = [];

        if ($driverOk) {
            $currentId = $request->session()->getId();

            $devices = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity')
                ->get()
                ->map(function ($s) use ($currentId) {
                    $ua = (string) $s->user_agent;

                    return [
                        'current' => $s->id === $currentId,
                        'label'   => $this->describeAgent($ua),
                        'mobile'  => (bool) preg_match('/Android|iPhone|iPad|Mobile/i', $ua),
                        'ip'      => $s->ip_address ?: '-',
                        'last'    => Carbon::createFromTimestamp($s->last_activity)->locale('id')->diffForHumans(),
                    ];
                })->all();
        }

        return view('settings.security', [
            'driverOk'   => $driverOk,
            'devices'    => $devices,
            'otherCount' => count(array_filter($devices, fn ($d) => !$d['current'])),
            'hasPassword'   => (bool) $user->has_password,
            'googleLinked'  => $user->google_id !== null,
            'googleEnabled' => filled(config('services.google.client_id')),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user        = $request->user();
        $hasPassword = (bool) $user->has_password;

        // Akun yang masuk lewat Google belum punya password: cukup membuat password baru
        // (tanpa "password saat ini").
        $rules = ['password' => ['required', 'confirmed', 'min:8']];
        if ($hasPassword) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'][]       = 'different:current_password';
        }

        $request->validate($rules, [
            'current_password.required'         => 'Masukkan password Anda saat ini.',
            'current_password.current_password' => 'Password saat ini salah.',
            'password.required'                 => 'Password baru wajib diisi.',
            'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
            'password.min'                      => 'Password baru minimal 8 karakter.',
            'password.different'                => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user->forceFill(['password' => $request->input('password')])->save();   // di-hash otomatis (cast); has_password otomatis true (User::saving)

        // Password berubah => perangkat lain yang mungkin dipakai orang lain ikut dikeluarkan.
        $this->revokeOtherDevices($request, $user);

        return back()->with('success', $hasPassword
            ? 'Password berhasil diganti. Perangkat lain sudah dikeluarkan dari akun Anda.'
            : 'Password berhasil dibuat. Sekarang Anda juga bisa masuk dengan email dan password.');
    }

    public function logoutOthers(Request $request)
    {
        $user = $request->user();

        if ($user->has_password) {   // akun Google tanpa password tidak punya yang bisa dikonfirmasi
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ], [
                'current_password.required'         => 'Masukkan password Anda saat ini.',
                'current_password.current_password' => 'Password saat ini salah.',
            ]);
        }

        $this->revokeOtherDevices($request, $user);

        return back()->with('success', 'Semua perangkat lain sudah dikeluarkan dari akun Anda.');
    }

    /** Putuskan akun Google. Hanya bila pengguna punya password, supaya tidak terkunci di luar akunnya. */
    public function googleUnlink(Request $request)
    {
        $user = $request->user();

        if (!$user->has_password) {
            return back()->withErrors(['google' => 'Buat password terlebih dahulu sebelum memutuskan Google, agar Anda tetap bisa masuk.']);
        }

        $user->forceFill(['google_id' => null])->save();

        return back()->with('success', 'Akun Google sudah diputus dari akun Anda.');
    }

    /** Keluarkan semua perangkat lain, tetapi pertahankan sesi perangkat ini. */
    private function revokeOtherDevices(Request $request, User $user): void
    {
        // 1) Putar token "ingat saya" supaya cookie lama di perangkat lain tidak berlaku lagi.
        $remembered = $request->hasCookie(Auth::getRecallerName());
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        if ($remembered) {
            Auth::login($user, true);   // perangkat ini tetap diingat, dengan token baru
        }

        // 2) Ganti ID sesi perangkat ini (dan hapus ID lamanya).
        $request->session()->regenerate(true);

        // 3) Hapus semua sesi lain milik pengguna ini.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }

    /* ------------------------------------------------------------------
     |  Notifikasi & Bantuan
     | ------------------------------------------------------------------ */

    public function notifications()
    {
        return view('settings.notifications');
    }

    public function help(Request $request)
    {
        $isAdmin = $request->user()->isAdmin();
        $groups  = $this->faqGroups();

        if (filled(config('services.google.client_id'))) {
            foreach ($groups as &$g) {
                if ($g['title'] === 'Akun & keamanan') {
                    $g['items'][] = [
                        'q' => 'Bisakah saya masuk atau daftar dengan Google?',
                        'a' => 'Bisa. Pilih “Masuk dengan Google” atau “Daftar dengan Google” di halaman masuk. Akun baru langsung dibuatkan otomatis. Jika Anda sudah punya akun dengan email yang sama, masuk dulu dengan password, lalu hubungkan Google di <a href="' . e(route('settings.security')) . '">Pengaturan › Keamanan</a>.',
                    ];
                }
            }
            unset($g);
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($isAdmin) {
            $groups[] = ['title' => 'Panduan petugas', 'items' => $this->adminGuide($appUrl)];
        }

        return view('settings.help', [
            'groups'    => $groups,
            'isAdmin'   => $isAdmin,
            'qrBase'    => $appUrl,
            'qrLocal'   => (bool) preg_match('~//(localhost|127\.|0\.0\.0\.0|\[::1\])~i', $appUrl),
            'contacts'  => $this->contacts(),
            'appName'   => config('app.name'),
            'version'   => config('support.version', '1.0'),
        ]);
    }

    /* ------------------------------------------------------------------
     |  Isi halaman Bantuan (angka diambil dari config/library.php agar selalu sesuai aturan)
     | ------------------------------------------------------------------ */

    private function faqGroups(): array
    {
        $c = fn (string $key, $default = null) => config('library.' . $key, $default);
        $a = fn (string $route, string $text) => '<a href="' . e(route($route)) . '">' . e($text) . '</a>';

        $open      = e($c('open_time', '08:00'));
        $close     = e($c('close_time', '15:00'));
        $days      = $this->describeDays((array) $c('open_days', [1, 2, 3, 4, 5, 6]));
        $slot      = (int) $c('slot_minutes', 30);
        $advance   = (int) $c('max_advance_days', 7);
        $maxActive = (int) $c('max_active_bookings', 2);
        $early     = (int) $c('checkin_early', 10);
        $grace     = (int) $c('checkin_grace', 15);
        $almost    = (int) $c('almost_done', 15);
        $maxTotal  = $this->minutes((int) $c('max_total_duration', 360));
        $durations = $this->listText(array_map(fn ($m) => $this->minutes((int) $m), (array) $c('durations', [60])), 'atau');
        $extend    = $this->listText(array_map(fn ($m) => $this->minutes((int) $m), (array) $c('extend_options', [15])), 'atau');

        return [
            ['title' => 'Booking & penggunaan meja', 'items' => [
                ['q' => 'Bagaimana cara booking meja?',
                 'a' => 'Buka menu ' . $a('bookings.create', 'Booking meja') . ', pilih meja, tanggal, dan durasi, lalu pilih jam mulai yang tersedia. Anda juga bisa memilih meja langsung dari ' . $a('denah', 'Denah meja') . '. Setelah booking berhasil, meja dicadangkan untuk Anda.'],
                ['q' => 'Kapan saja booking bisa dibuat?',
                 'a' => 'Booking tersedia pada hari <b>' . e($days) . '</b>, pukul <b>' . $open . '–' . $close . '</b>. Jam mulai dipilih per ' . $slot . ' menit, dan booking bisa dibuat hingga ' . $advance . ' hari ke depan.'],
                ['q' => 'Berapa lama saya boleh memakai meja?',
                 'a' => 'Pilihan durasi: ' . e($durations) . '. Sesi yang sedang berjalan bisa diperpanjang, dengan total maksimal <b>' . e($maxTotal) . '</b> per sesi dan tidak melewati jam tutup.'],
                ['q' => 'Berapa meja yang boleh saya booking sekaligus?',
                 'a' => 'Maksimal <b>' . $maxActive . ' booking aktif</b> pada satu waktu (booking yang belum selesai), dan jamnya tidak boleh bertabrakan. Setelah booking selesai atau dibatalkan, Anda bisa booking lagi.'],
                ['q' => 'Bisakah saya membatalkan booking?',
                 'a' => 'Bisa, selama booking belum dimulai (status “Sudah dibooking”). Buka ' . $a('bookings.index', 'Riwayat') . ', pilih booking, lalu tekan Batalkan. Sesi yang sudah berjalan tidak bisa dibatalkan; akhiri dengan Check-out.'],
                ['q' => 'Bagaimana cara memperpanjang waktu?',
                 'a' => 'Saat sesi berjalan, buka detail sesi (tombol Detail pada bar sesi atau lewat Riwayat), lalu pilih tambahan waktu: ' . e($extend) . '. Perpanjangan ditolak jika melewati jam tutup (' . $close . '), melebihi batas total ' . e($maxTotal) . ' per sesi, atau meja sudah dibooking pengunjung lain setelah sesi Anda.'],
                ['q' => 'Bagaimana jika ingin selesai lebih awal?',
                 'a' => 'Buka detail sesi dan tekan <b>Check-out</b>. Meja langsung bisa dipakai pengunjung lain.'],
            ]],
            ['title' => 'Check-in & QR', 'items' => [
                ['q' => 'Bagaimana cara check-in?',
                 'a' => 'Datang ke meja yang Anda booking, buka menu ' . $a('scan', 'Scan QR') . ' lalu arahkan kamera ke QR Code di meja (atau scan dengan aplikasi kamera bawaan HP), kemudian konfirmasi. Check-in dibuka <b>' . $early . ' menit sebelum</b> jam mulai.'],
                ['q' => 'Bagaimana jika saya terlambat?',
                 'a' => 'Anda punya waktu <b>' . $grace . ' menit</b> setelah jam mulai untuk check-in. Lewat dari itu booking otomatis berstatus “Tidak hadir” dan meja dibuka untuk pengunjung lain.'],
                ['q' => 'Kamera tidak mau menyala saat scan QR',
                 'a' => 'Izinkan akses kamera pada browser (ikon gembok di kolom alamat). Kamera hanya berfungsi jika situs dibuka lewat HTTPS. Jika tetap gagal, scan QR dengan aplikasi kamera bawaan HP lalu buka tautan yang muncul.'],
                ['q' => 'Apa arti warna meja di denah?',
                 'a' => 'Pada ' . $a('denah', 'Denah meja') . ': 🟢 <b>Tersedia</b>, 🔴 <b>Sedang digunakan</b>, 🔵 <b>Sudah dibooking</b> (belum check-in), 🟡 <b>Hampir selesai</b> (sisa waktu ' . $almost . ' menit atau kurang).'],
                ['q' => 'Kapan saya diingatkan sisa waktu?',
                 'a' => 'Saat sisa waktu 15 menit, 5 menit, dan ketika waktu habis, lewat pesan di layar, suara, getar, dan notifikasi browser. Pengingat hanya muncul selama halaman aplikasi terbuka. Atur di ' . $a('settings.notifications', 'Pengaturan › Notifikasi') . '.'],
            ]],
            ['title' => 'Akun & keamanan', 'items' => [
                ['q' => 'Bagaimana cara mengganti password?',
                 'a' => 'Buka ' . $a('settings.security', 'Pengaturan › Keamanan') . ', isi password saat ini dan password baru. Setelah diganti, perangkat lain otomatis keluar dari akun Anda.'],
                ['q' => 'Bagaimana cara mengganti nama atau email?',
                 'a' => 'Buka ' . $a('settings.profile', 'Pengaturan › Profil') . '. Mengganti email meminta password Anda. Email dipakai untuk reset password, jadi pastikan email baru masih aktif.'],
                ['q' => 'Saya lupa password',
                 'a' => 'Di halaman masuk pilih “Lupa password”, lalu masukkan email akun Anda. Tautan untuk membuat password baru akan dikirim ke email tersebut. Jika email sudah tidak bisa diakses, hubungi petugas perpustakaan.'],
                ['q' => 'Bisakah ID anggota diubah?',
                 'a' => 'ID anggota tidak bisa diubah sendiri. Jika datanya keliru, hubungi petugas perpustakaan.'],
                ['q' => 'Akun saya tidak bisa dipakai masuk',
                 'a' => 'Akun bisa dinonaktifkan oleh petugas. Jika Anda yakin password sudah benar, hubungi petugas perpustakaan.'],
            ]],
        ];
    }

    private function adminGuide(string $appUrl): array
    {
        $a = fn (string $route, string $text) => '<a href="' . e(route($route)) . '">' . e($text) . '</a>';

        return [
            ['q' => 'Mencetak QR meja',
             'a' => 'Buka ' . $a('admin.desks.index', 'Kelola meja') . ', lalu pilih QR pada satu meja atau “QR semua” untuk mencetak seluruhnya dan tempel di meja masing-masing. QR berisi alamat situs dari pengaturan <b>APP_URL</b> (saat ini: <b>' . e($appUrl !== '' ? $appUrl : '-') . '</b>). Pastikan alamat itu benar sebelum mencetak, karena QR yang sudah tercetak tidak bisa diubah.'],
            ['q' => 'Membatalkan booking pengunjung',
             'a' => 'Buka ' . $a('admin.bookings.index', 'Kelola booking') . ', cari booking yang dimaksud, lalu pilih Batalkan. Jika sesi sedang berjalan, sesi langsung diakhiri dan meja dibuka kembali.'],
            ['q' => 'Menonaktifkan atau menghapus meja',
             'a' => '<b>Menonaktifkan</b> menyembunyikan meja dari denah tanpa menghilangkan riwayat dan bisa diaktifkan lagi. <b>Menghapus</b> membatalkan semua booking mendatang di meja itu dan tidak bisa diurungkan. Meja yang sedang dipakai tidak bisa dihapus.'],
            ['q' => 'Menonaktifkan akun pengunjung',
             'a' => 'Buka ' . $a('admin.users.index', 'Kelola pengguna') . ' lalu nonaktifkan akun yang dimaksud. Akun yang dinonaktifkan langsung keluar dan tidak bisa masuk. Akun administrator tidak bisa dinonaktifkan dari sini.'],
            ['q' => 'Melihat laporan dan mengekspor data',
             'a' => 'Buka ' . $a('admin.reports.index', 'Laporan') . ', pilih rentang tanggal, lalu tekan Ekspor CSV untuk dibuka di Excel. Laporan memuat jumlah booking, jam sibuk, dan meja terpopuler.'],
            ['q' => 'Memantau penggunaan meja secara langsung',
             'a' => 'Buka ' . $a('admin.monitoring', 'Monitoring realtime') . ' untuk melihat meja yang sedang dipakai, siapa penggunanya, dan sisa waktunya. Halaman ini diperbarui otomatis.'],
        ];
    }

    /** Kontak petugas dari config/support.php; yang kosong tidak ditampilkan. */
    private function contacts(): array
    {
        $c     = (array) config('support.contact', []);
        $items = [];

        if (!empty($c['phone'])) {
            $items[] = ['label' => 'Telepon', 'value' => $c['phone'], 'href' => 'tel:' . preg_replace('/[^\d+]/', '', $c['phone'])];
        }
        if (!empty($c['whatsapp'])) {
            $items[] = ['label' => 'WhatsApp', 'value' => $c['whatsapp'], 'href' => 'https://wa.me/' . preg_replace('/\D+/', '', $c['whatsapp'])];
        }
        if (!empty($c['email'])) {
            $items[] = ['label' => 'Email', 'value' => $c['email'], 'href' => 'mailto:' . $c['email']];
        }
        if (!empty($c['hours'])) {
            $items[] = ['label' => 'Jam layanan', 'value' => $c['hours'], 'href' => null];
        }
        if (!empty($c['address'])) {
            $items[] = ['label' => 'Alamat', 'value' => $c['address'], 'href' => null];
        }

        return $items;
    }

    /* ------------------------------------------------------------------
     |  Fungsi bantu
     | ------------------------------------------------------------------ */

    private function initials(User $user): string
    {
        return collect(preg_split('/\s+/', trim($user->name)))
            ->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
            ->implode('');
    }

    /** "Chrome di Windows" dari string User-Agent (perkiraan sederhana). */
    private function describeAgent(string $ua): string
    {
        // Urutan penting: UA Edge/Opera/Chrome sama-sama memuat "Chrome", UA Android memuat "Linux", dst.
        $browser = match (true) {
            str_contains($ua, 'Edg/')                                    => 'Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera')        => 'Opera',
            str_contains($ua, 'Firefox/'), str_contains($ua, 'FxiOS')    => 'Firefox',
            str_contains($ua, 'Chrome/'), str_contains($ua, 'CriOS')     => 'Chrome',
            str_contains($ua, 'Safari/')                                 => 'Safari',
            default                                                      => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'Windows')                                 => 'Windows',
            str_contains($ua, 'Android')                                 => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad')       => 'iOS',
            str_contains($ua, 'Mac OS X')                                => 'macOS',
            str_contains($ua, 'Linux')                                   => 'Linux',
            default                                                      => 'perangkat lain',
        };

        return $browser . ' di ' . $os;
    }

    /** [1,2,3,4,6,0] -> "Senin–Kamis dan Sabtu–Minggu" (0 = Minggu, 1 = Senin, ...). */
    private function describeDays(array $open): string
    {
        $order = [1, 2, 3, 4, 5, 6, 0];   // pekan dimulai Senin
        $names = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

        $ranges = [];
        $start  = null;
        $prev   = null;
        foreach ($order as $i => $day) {
            if (in_array($day, $open, true)) {
                $start ??= $i;
                $prev = $i;
            } elseif ($start !== null) {
                $ranges[] = [$start, $prev];
                $start    = null;
            }
        }
        if ($start !== null) {
            $ranges[] = [$start, $prev];
        }

        $parts = array_map(
            fn ($r) => $r[0] === $r[1]
                ? $names[$order[$r[0]]]
                : $names[$order[$r[0]]] . '–' . $names[$order[$r[1]]],
            $ranges
        );

        return $parts ? $this->listText($parts, 'dan') : '-';
    }

    /** 90 -> "1 jam 30 menit". */
    private function minutes(int $m): string
    {
        if ($m < 60) {
            return $m . ' menit';
        }

        $h = intdiv($m, 60);
        $r = $m % 60;

        return $r ? "{$h} jam {$r} menit" : "{$h} jam";
    }

    /** ['a','b','c'], 'atau' -> "a, b, atau c". */
    private function listText(array $items, string $word): string
    {
        $items = array_values($items);
        $n     = count($items);

        if ($n <= 1) {
            return $items[0] ?? '-';
        }
        if ($n === 2) {
            return $items[0] . ' ' . $word . ' ' . $items[1];
        }

        return implode(', ', array_slice($items, 0, -1)) . ', ' . $word . ' ' . $items[$n - 1];
    }
}
