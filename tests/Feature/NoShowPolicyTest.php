<?php

namespace Tests\Feature;

use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Desk;
use App\Models\User;
use App\Services\BookingService;
use App\Services\NoShowPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NoShowPolicyTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-28 12:00:00')); // Rabu
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role = 'member'): User
    {
        $this->seq++;
        return User::create([
            'name' => "User $this->seq", 'email' => "u{$this->seq}@example.test",
            'password' => 'password', 'role' => $role, 'is_active' => true,
        ]);
    }

    private function desk(): Desk
    {
        $this->seq++;
        return Desk::create(['code' => "T-$this->seq", 'name' => 'Meja', 'zone' => 'Ruang Referensi', 'capacity' => 1]);
    }

    /** Booking yang jam mulainya sudah lewat jauh dari toleransi check-in, belum di-check-in. */
    private function missedBooking(User $user, string $start): Booking
    {
        $s = Carbon::parse($start);
        return Booking::create([
            'user_id' => $user->id, 'desk_id' => $this->desk()->id,
            'start_at' => $s, 'end_at' => $s->copy()->addHour(),
            'purpose' => 'membaca', 'status' => Booking::BOOKED,
        ]);
    }

    private function sync(): void
    {
        app(BookingService::class)->sync();
    }

    public function test_dua_kali_tidak_hadir_belum_memblokir(): void
    {
        $u = $this->user();
        $this->missedBooking($u, '2026-10-26 09:00');
        $this->missedBooking($u, '2026-10-27 09:00');
        $this->sync();

        $u->refresh();
        $this->assertSame(2, NoShowPolicy::count($u));
        $this->assertFalse(NoShowPolicy::isBlocked($u));
        $this->assertNull($u->booking_blocked_until);
    }

    public function test_kali_ketiga_memblokir_selama_7_hari_dan_hitungan_direset(): void
    {
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();

        $u->refresh();
        $this->assertTrue(NoShowPolicy::isBlocked($u));
        $this->assertSame('2026-11-04 12:00:00', $u->booking_blocked_until->format('Y-m-d H:i:s'));
        $this->assertSame(0, NoShowPolicy::count($u), 'hitungan harus mulai dari nol setelah blokir berlaku');
    }

    public function test_booking_baru_ditolak_saat_diblokir_dan_pesannya_menyebut_tanggal(): void
    {
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();

        try {
            app(BookingService::class)->create($u->refresh(), $this->desk(), Carbon::parse('2026-10-29 09:00'), 60, 'membaca');
            $this->fail('Booking seharusnya ditolak.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('diblokir sementara sampai 04/11/2026 12:00', $e->getMessage());
        }
    }

    public function test_pengguna_yang_diblokir_tidak_bisa_check_in_ke_booking_lama(): void
    {
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }

        // Booking ini masih berada dalam jendela check-in ketika blokir diberlakukan.
        $desk = $this->desk();
        $currentBooking = Booking::create([
            'user_id' => $u->id,
            'desk_id' => $desk->id,
            'start_at' => Carbon::parse('2026-10-28 12:00'),
            'end_at' => Carbon::parse('2026-10-28 13:00'),
            'purpose' => 'membaca',
            'status' => Booking::BOOKED,
        ]);

        $this->sync();
        $this->assertTrue(NoShowPolicy::isBlocked($u->refresh()));

        try {
            app(BookingService::class)->checkIn($u->refresh(), $desk);
            $this->fail('Pengguna yang sedang diblokir seharusnya tidak dapat check-in.');
        } catch (BookingException $e) {
            $this->assertStringContainsString('Check-in tidak dapat dilakukan', $e->getMessage());
        }

        $this->assertSame(Booking::BOOKED, $currentBooking->fresh()->status);
        $this->assertNull($currentBooking->fresh()->checked_in_at);
    }

    public function test_blokir_berakhir_sendiri_setelah_masanya(): void
    {
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();

        Carbon::setTestNow(Carbon::parse('2026-11-04 12:01:00'));
        $this->assertFalse(NoShowPolicy::isBlocked($u->refresh()));

        $b = app(BookingService::class)->create($u, $this->desk(), Carbon::parse('2026-11-05 09:00'), 60, 'membaca');
        $this->assertSame(Booking::BOOKED, $b->status);
    }

    public function test_tidak_hadir_yang_sudah_lewat_jendela_30_hari_tidak_dihitung(): void
    {
        $u = $this->user();
        $this->missedBooking($u, '2026-09-20 09:00'); // 38 hari lalu
        $this->missedBooking($u, '2026-09-25 09:00'); // 33 hari lalu
        $this->missedBooking($u, '2026-10-27 09:00'); // kemarin
        $this->sync();

        $u->refresh();
        $this->assertSame(1, NoShowPolicy::count($u));
        $this->assertFalse(NoShowPolicy::isBlocked($u));
    }

    public function test_pembatalan_sebelum_mulai_tidak_dihitung_tidak_hadir(): void
    {
        $u = $this->user();
        $b = app(BookingService::class)->create($u, $this->desk(), Carbon::parse('2026-10-29 09:00'), 60, 'membaca');
        app(BookingService::class)->cancel($b, 'member', 'berubah rencana');
        $this->sync();

        $this->assertSame(0, NoShowPolicy::count($u->refresh()));
    }

    public function test_pengunjung_yang_check_in_tepat_waktu_tidak_dihukum(): void
    {
        $u = $this->user();
        for ($i = 0; $i < 4; $i++) {
            $s = Carbon::parse('2026-10-28 08:00')->subDays($i + 1);
            Booking::create([
                'user_id' => $u->id, 'desk_id' => $this->desk()->id, 'start_at' => $s, 'end_at' => $s->copy()->addHour(),
                'purpose' => 'membaca', 'status' => Booking::COMPLETED,
                'checked_in_at' => $s, 'checked_out_at' => $s->copy()->addHour(),
            ]);
        }
        $this->sync();
        $this->assertSame(0, NoShowPolicy::count($u));
        $this->assertFalse(NoShowPolicy::isBlocked($u->refresh()));
    }

    public function test_admin_bisa_membuka_blokir_dan_hitungan_direset(): void
    {
        $admin = $this->user('admin');
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();
        $this->assertTrue(NoShowPolicy::isBlocked($u->refresh()));

        $this->actingAs($admin)->post(route('admin.users.unblock', $u))->assertRedirect();

        $u->refresh();
        $this->assertFalse(NoShowPolicy::isBlocked($u));
        $this->assertNull($u->booking_blocked_until);
        $this->assertSame(0, NoShowPolicy::count($u));
    }

    public function test_pengunjung_biasa_tidak_boleh_membuka_blokir_dirinya_sendiri(): void
    {
        $u = $this->user();
        $this->actingAs($u)->post(route('admin.users.unblock', $u))->assertForbidden();
    }

    public function test_fitur_bisa_dimatikan_lewat_config(): void
    {
        config(['library.no_show.enabled' => false]);
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();

        $this->assertFalse(NoShowPolicy::isBlocked($u->refresh()));
        $this->assertNull($u->booking_blocked_until);
    }

    public function test_banner_dan_tombol_nonaktif_tampil_di_halaman_booking_saat_diblokir(): void
    {
        $u = $this->user();
        foreach (['2026-10-25 09:00', '2026-10-26 09:00', '2026-10-27 09:00'] as $t) {
            $this->missedBooking($u, $t);
        }
        $this->sync();

        $html = $this->actingAs($u->refresh())->get(route('bookings.create'))->assertOk()->getContent();
        $this->assertStringContainsString('diblokir sementara sampai 04/11/2026 12:00', $html);
        $this->assertMatchesRegularExpression('/id="submit-btn"\s+disabled/', $html);
    }

    public function test_banner_peringatan_muncul_setelah_tidak_hadir_pertama(): void
    {
        $u = $this->user();
        $this->missedBooking($u, '2026-10-27 09:00');
        $this->sync();

        $this->actingAs($u->refresh())->get(route('denah'))->assertOk()
            ->assertSee('tidak hadir 1 kali', false);
    }

    public function test_pengunjung_bersih_tidak_melihat_banner(): void
    {
        $u = $this->user();
        $this->actingAs($u)->get(route('bookings.create'))->assertOk()
            ->assertDontSee('tidak hadir', false)->assertDontSee('diblokir', false);
    }
}
