<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    private function range(Request $r): array
    {
        // Tanpa validasi, input asal seperti ?from=abc membuat Carbon::parse() melempar
        // exception (error 500). Kolom tanggal HTML selalu mengirim format Y-m-d.
        $r->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to'   => ['nullable', 'date_format:Y-m-d'],
        ], [
            'from.date_format' => 'Format tanggal "Dari" tidak valid.',
            'to.date_format'   => 'Format tanggal "Sampai" tidak valid.',
        ]);

        $from = Carbon::parse($r->input('from') ?: now()->startOfMonth()->toDateString())->startOfDay();
        $to   = Carbon::parse($r->input('to') ?: today()->toDateString())->endOfDay();

        return [$from, $to];
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        $byStatus = Booking::whereBetween('start_at', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as c'))->groupBy('status')->pluck('c', 'status');

        $totalBookings = $byStatus->sum();

        $usedStatuses = [Booking::ACTIVE, Booking::COMPLETED];

        $sessions = Booking::whereBetween('start_at', [$from, $to])
            ->whereIn('status', $usedStatuses)
            ->whereNotNull('checked_in_at')
            ->count();

        $usedDeskCount = Booking::whereBetween('start_at', [$from, $to])
            ->whereIn('status', $usedStatuses)
            ->whereNotNull('checked_in_at')
            ->distinct('desk_id')
            ->count('desk_id');

        // Samakan dengan statistik meja: sesi ACTIVE tetap dihitung sampai waktu sekarang.
        $usedMinutes = (int) Booking::whereBetween('start_at', [$from, $to])
            ->whereIn('status', $usedStatuses)
            ->whereNotNull('checked_in_at')
            ->sum(DB::raw('GREATEST(0, TIMESTAMPDIFF(MINUTE, checked_in_at, COALESCE(checked_out_at, NOW())))'));

        $topDesks = Booking::join('desks', 'desks.id', '=', 'bookings.desk_id')
            ->whereBetween('bookings.start_at', [$from, $to])
            ->whereIn('bookings.status', $usedStatuses)
            ->whereNotNull('bookings.checked_in_at')
            ->select(
                'desks.code',
                'desks.name',
                DB::raw('COUNT(*) as total'),
                DB::raw('COALESCE(SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, bookings.checked_in_at, COALESCE(bookings.checked_out_at, NOW())))), 0) as minutes')
            )
            ->groupBy('desks.id', 'desks.code', 'desks.name')
            ->orderByDesc('total')->orderByDesc('minutes')->limit(10)->get();

        // Statistik tujuan penggunaan meja (booking valid, tidak dibatalkan/tidak hadir).
        $purposeStats = Booking::whereBetween('start_at', [$from, $to])
            ->whereIn('status', $usedStatuses)
            ->whereNotNull('checked_in_at')
            ->select('purpose', DB::raw('COUNT(*) as total'))
            ->groupBy('purpose')
            ->orderByDesc('total')
            ->get();

        $purposeLabels = [
            'membaca'         => '📖 Membaca',
            'tugas'           => '📝 Mengerjakan tugas',
            'belajar'         => '💻 Belajar',
            'penelitian'      => '🔎 Penelitian / mencari referensi',
            'diskusi'         => '👥 Diskusi kelompok',
            'membaca_bersama' => '📚 Membaca bersama',
            'lainnya'         => '✏️ Keperluan lainnya',
        ];

        $purposeStats->transform(function ($item) use ($purposeLabels) {
            $item->label = $purposeLabels[$item->purpose] ?? ucwords(str_replace('_', ' ', $item->purpose));
            return $item;
        });

        $purposeTotal = (int) $purposeStats->sum('total');

        // Statistik pengguna: hanya booking yang valid pada periode laporan.
        // Booking dibatalkan dan no-show tidak dihitung sebagai aktivitas penggunaan.
        $userUsageStatuses = $usedStatuses;
        $userBookingStats = DB::table('bookings')
            ->join('users', 'users.id', '=', 'bookings.user_id')
            ->whereBetween('bookings.start_at', [$from, $to])
            ->whereIn('bookings.status', $userUsageStatuses)
            ->whereNotNull('bookings.checked_in_at')
            ->select(
                'users.id as user_id',
                'users.name as user_name',
                'users.member_id as member_id',
                DB::raw('COUNT(bookings.id) as total_bookings')
            )
            ->groupBy('users.id', 'users.name', 'users.member_id')
            ->orderByDesc('total_bookings')
            ->orderBy('users.name')
            ->limit(10)
            ->get();

        $topUserIds = $userBookingStats->pluck('user_id')->all();
        $deskByUser = collect();
        $purposeByUser = collect();

        if (!empty($topUserIds)) {
            $deskByUser = DB::table('bookings')
                ->leftJoin('desks', 'desks.id', '=', 'bookings.desk_id')
                ->whereBetween('bookings.start_at', [$from, $to])
                ->whereIn('bookings.status', $userUsageStatuses)
                ->whereNotNull('bookings.checked_in_at')
                ->whereIn('bookings.user_id', $topUserIds)
                ->select(
                    'bookings.user_id',
                    DB::raw("COALESCE(desks.code, 'Meja dihapus') as desk_code"),
                    DB::raw('COUNT(bookings.id) as total')
                )
                ->groupBy('bookings.user_id', 'desks.code')
                ->orderByDesc('total')
                ->get()
                ->groupBy('user_id');

            $purposeByUser = DB::table('bookings')
                ->whereBetween('start_at', [$from, $to])
                ->whereIn('bookings.status', $userUsageStatuses)
                ->whereNotNull('bookings.checked_in_at')
                ->whereIn('bookings.user_id', $topUserIds)
                ->select('user_id', 'purpose', DB::raw('COUNT(*) as total'))
                ->groupBy('user_id', 'purpose')
                ->orderByDesc('total')
                ->get()
                ->groupBy('user_id');
        }

        $userPurposeLabels = [
            'membaca' => 'Membaca',
            'tugas' => 'Mengerjakan tugas',
            'belajar' => 'Belajar',
            'penelitian' => 'Penelitian / mencari referensi',
            'diskusi' => 'Diskusi kelompok',
            'membaca_bersama' => 'Membaca bersama',
            'lainnya' => 'Keperluan lainnya',
        ];

        $userBookingStats->transform(function ($user) use ($deskByUser, $purposeByUser, $userPurposeLabels) {
            $userDesks = $deskByUser->get($user->user_id, collect());
            $userPurposes = $purposeByUser->get($user->user_id, collect());
            $user->favorite_desk = $userDesks->first()->desk_code ?? '—';
            $purpose = $userPurposes->first()->purpose ?? null;
            $user->top_purpose = $purpose === null
                ? '—'
                : ($userPurposeLabels[$purpose] ?? ucwords(str_replace('_', ' ', $purpose)));
            return $user;
        });

        $maxUserBookings = max(1, (int) $userBookingStats->max('total_bookings'));

        $hours = Booking::whereBetween('start_at', [$from, $to])
            ->whereIn('status', $usedStatuses)
            ->whereNotNull('checked_in_at')
            ->select(DB::raw('HOUR(start_at) as h'), DB::raw('COUNT(*) as total'))
            ->groupBy('h')->orderBy('h')->pluck('total', 'h');
        // Jangkauan jam semua ruang (termasuk Sabtu–Minggu sampai 20.00), bukan hanya jam hari kerja.
        $schedule  = app(\App\Services\BookingService::class);
        $openHour  = $schedule->earliestOpenHour();
        $closeHour = $schedule->latestCloseHour();
        $busiest   = [];
        for ($h = $openHour; $h < max($closeHour, $openHour + 1); $h++) {
            $busiest[$h] = (int) ($hours[$h] ?? 0);
        }

        return view('admin.reports.index', [
            'from' => $from, 'to' => $to,
            'byStatus' => $byStatus, 'totalBookings' => $totalBookings,
            'sessions' => $sessions,
            'usedMinutes' => $usedMinutes,
            'usedDeskCount' => $usedDeskCount,
            'topDesks' => $topDesks, 'busiest' => $busiest,
            'purposeStats' => $purposeStats, 'purposeTotal' => $purposeTotal,
            'userBookingStats' => $userBookingStats, 'maxUserBookings' => $maxUserBookings,
        ]);
    }

    /**
     * Netralisasi nilai teks yang berpotensi ditafsirkan sebagai formula spreadsheet.
     * Prefix apostrof membuat Excel memperlakukannya sebagai teks.
     */
    private static function safeCsvCell($value): string
    {
        $value = (string) ($value ?? '');

        if (preg_match('/^[\\x00-\\x20]*[=+\\-@]/u', $value) || preg_match('/^[\\t\\r\\n]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    /** Export CSV — langsung bisa dibuka di Microsoft Excel. */
    public function export(Request $request)
    {
        [$from, $to] = $this->range($request);
        $filename = 'laporan-riwayat-reservasi_' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM UTF-8 agar Excel membaca karakter dengan benar
            fwrite($out, "sep=,\n");        // paksa Excel memakai koma sebagai pemisah
            fputcsv($out, ['Kode', 'Meja', 'Nama Pengunjung', 'ID Anggota', 'Email', 'Tujuan Penggunaan', 'Detail Tujuan', 'Tanggal', 'Mulai', 'Selesai', 'Status', 'Check-in', 'Check-out', 'Durasi Pakai (menit)', 'Perpanjangan (menit)']);

            Booking::with(['desk', 'user'])->whereBetween('start_at', [$from, $to])
                ->orderBy('start_at')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $b) {
                        fputcsv($out, array_map([self::class, 'safeCsvCell'], [
                            $b->code, $b->desk?->code, $b->user?->name, $b->user?->member_id, $b->user?->email,
                            $b->purpose_label, $b->purpose_detail,
                            $b->start_at->format('Y-m-d'), $b->start_at->format('H:i'), $b->end_at->format('H:i'),
                            $b->status_label,
                            $b->checked_in_at?->format('H:i'), $b->checked_out_at?->format('H:i'),
                            $b->used_minutes, $b->extended_minutes,
                        ]));
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
