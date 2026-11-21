<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Desk;
use App\Services\BookingService;
use App\Services\InAppNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private BookingService $service, private InAppNotificationService $notifications)
    {
    }

    /** Riwayat booking pengunjung */
    public function index(Request $request)
    {
        $this->service->sync();

        $bookings = Booking::with('desk')
            ->where('user_id', auth()->id())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('start_at')
            ->paginate(10)->withQueryString();

        return view('member.bookings.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $order = array_flip(config('library.zones'));
        $desks = Desk::where('is_active', true)->orderBy('code')->get()
            ->sortBy(fn (Desk $d) => sprintf('%03d-%s', $order[$d->zone] ?? 999, $d->code))->values();

        return view('member.bookings.create', [
            'desks'      => $desks,
            'selected'   => (int) $request->query('desk', old('desk_id', $desks->first()?->id)),
            'durations'  => config('library.durations'),
            'minDate'    => today()->toDateString(),
            'maxDate'    => today()->addDays((int) config('library.max_advance_days'))->toDateString(),
            'scheduleLines' => $this->service->scheduleLines(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'desk_id'    => 'required|exists:desks,id',
            'date'       => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'duration'       => ['required', 'integer', Rule::in(config('library.durations'))],
            'purpose'        => ['required', 'string', Rule::in(array_keys(Booking::PURPOSES))],
            'purpose_detail' => ['nullable', 'string', 'max:150', 'required_if:purpose,lainnya'],
        ], [
            'start_time.required'   => 'Pilih jam mulai terlebih dahulu.',
            'purpose.required'      => 'Pilih tujuan penggunaan meja.',
            'purpose_detail.required_if' => 'Jelaskan tujuan penggunaan meja.',
        ]);

        $desk  = Desk::findOrFail($data['desk_id']);
        $start = Carbon::createFromFormat('Y-m-d H:i', $data['date'] . ' ' . $data['start_time']);

        try {
            $booking = $this->service->create(
                $request->user(),
                $desk,
                $start,
                (int) $data['duration'],
                $data['purpose'],
                $data['purpose_detail'] ?? null,
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        $booking->load('desk');
        $this->notifications->sendOnce(
            $request->user(),
            'booking_created',
            'Booking berhasil dibuat',
            'Booking ' . $booking->code . ' di meja ' . $booking->desk->code . ' sudah tercatat. Jangan lupa check-in saat tiba.',
            $booking,
        );

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil! Scan QR di meja saat tiba untuk check-in.');
    }

    public function show(Booking $booking)
    {
        $this->authorizeOwner($booking);
        $this->service->sync();
        $booking->refresh()->load('desk');

        $extendOptions = [];
        if ($booking->status === Booking::ACTIVE) {
            foreach (config('library.extend_options') as $m) {
                $extendOptions[$m] = $this->service->extendError($booking, $m);
            }
        }

        return view('member.bookings.show', compact('booking', 'extendOptions'));
    }

    public function cancel(Booking $booking)
    {
        $this->authorizeOwner($booking);

        if ($booking->status !== Booking::BOOKED) {
            return back()->withErrors(['booking' => 'Hanya booking yang belum dimulai yang bisa dibatalkan.']);
        }

        try {
            $this->service->cancel($booking, 'member', 'Dibatalkan pengunjung');
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.index')->with('success', 'Booking dibatalkan.');
    }

    public function checkout(Booking $booking)
    {
        $this->authorizeOwner($booking);

        try {
            $this->service->checkOut($booking);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Check-out berhasil. Terima kasih! Meja kembali tersedia.');
    }

    public function extend(Request $request, Booking $booking)
    {
        $this->authorizeOwner($booking);
        $data = $request->validate(['minutes' => 'required|integer']);

        try {
            $this->service->extend($booking, (int) $data['minutes']);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('success', 'Waktu berhasil diperpanjang ' . $data['minutes'] . ' menit.');
    }

    private function authorizeOwner(Booking $booking): void
    {
        abort_unless($booking->user_id === auth()->id(), 403);
    }
}
