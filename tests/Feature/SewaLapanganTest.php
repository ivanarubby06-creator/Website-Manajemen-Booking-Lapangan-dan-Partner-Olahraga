<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Matchmaking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SewaLapanganTest extends TestCase
{
    use RefreshDatabase;

    private function makeCourt(): Court
    {
        return Court::create([
            'name' => 'Futsal A', 'type' => 'futsal', 'price_per_hour' => 100000,
            'open_hour' => 8, 'close_hour' => 22,
        ]);
    }

    private function makeUser(string $role = 'user'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function payload(Court $court, array $extra = []): array
    {
        return array_merge([
            'court_id'     => $court->id,
            'booking_date' => today()->addDay()->toDateString(),
            'start_hour'   => 10,
            'duration'     => 2,
        ], $extra);
    }

    // T01: tamu tidak bisa memesan
    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->post(route('bookings.store'), [])->assertRedirect(route('login'));
    }

    // T02: pelanggan membuat pesanan -> status Pending, total harga benar
    public function test_pelanggan_bisa_membuat_pesanan_pending(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court))
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'court_id' => $court->id, 'start_hour' => 10, 'duration' => 2,
            'status' => 'pending', 'total_price' => 200000,
        ]);
    }

    // T03: anti double booking (jam yang beririsan ditolak)
    public function test_double_booking_ditolak(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court)); // 10-12

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court, ['start_hour' => 11, 'duration' => 1]))
            ->assertSessionHasErrors('start_hour');

        $this->assertSame(1, Booking::count());
    }

    // T04: jam yang bersebelahan (12:00 setelah 10-12) boleh dipesan
    public function test_jam_bersebelahan_boleh_dipesan(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court));
        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court, ['start_hour' => 12, 'duration' => 1]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }

    // T05: jam di luar operasional ditolak
    public function test_jam_di_luar_operasional_ditolak(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court, ['start_hour' => 21, 'duration' => 3]))
            ->assertSessionHasErrors('start_hour');
    }

    // T06: opsi sparing -> data masuk ke tabel matchmakings
    public function test_opsi_sparing_tercatat(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court, [
            'find_opponent' => 1, 'team_name' => 'FC Uji', 'skill_level' => 'mahir', 'whatsapp' => '081234567890',
        ]));

        $this->assertDatabaseHas('matchmakings', ['team_name' => 'FC Uji', 'status' => 'open']);
    }

    // T07: sparing wajib mengisi nama tim jika dicentang
    public function test_sparing_wajib_isi_nama_tim(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court, ['find_opponent' => 1]))
            ->assertSessionHasErrors(['team_name', 'whatsapp', 'skill_level']);
    }

    // T08: pelanggan tidak bisa masuk panel admin
    public function test_pelanggan_tidak_bisa_akses_admin(): void
    {
        $this->actingAs($this->makeUser())->get(route('admin.dashboard'))->assertForbidden();
    }

    // T09: admin bisa membuka dashboard
    public function test_admin_bisa_akses_dashboard(): void
    {
        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))->assertOk();
    }

    // T10: admin tidak bisa memesan sebagai pelanggan
    public function test_admin_tidak_bisa_memesan(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser('admin'))
            ->post(route('bookings.store'), $this->payload($court))
            ->assertForbidden();
    }

    // T11: unggah bukti bayar
    public function test_pelanggan_bisa_unggah_bukti(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();
        $user  = $this->makeUser();

        $this->actingAs($user)->post(route('bookings.store'), $this->payload($court));
        $booking = Booking::first();

        $this->actingAs($user)
            ->post(route('bookings.proof', $booking), ['proof' => UploadedFile::fake()->create('bukti.pdf', 100)])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($booking->fresh()->payment_proof);
        Storage::disk('public')->assertExists($booking->fresh()->payment_proof);
    }

    // T12: konfirmasi tanpa bukti ditolak
    public function test_konfirmasi_tanpa_bukti_ditolak(): void
    {
        $court = $this->makeCourt();
        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court));
        $booking = Booking::first();

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.bookings.approve', $booking))
            ->assertSessionHas('error');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    // T13: konfirmasi dengan bukti -> Approved
    public function test_admin_konfirmasi_menjadi_approved(): void
    {
        $court = $this->makeCourt();
        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court));
        $booking = Booking::first();
        $booking->update(['payment_proof' => 'payment-proofs/x.pdf']);

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.bookings.approve', $booking))
            ->assertSessionHas('success');

        $this->assertSame('approved', $booking->fresh()->status);
    }

    // T14: pesanan ditolak melepas slot sehingga bisa dipesan lagi
    public function test_slot_tersedia_lagi_setelah_ditolak(): void
    {
        $court = $this->makeCourt();
        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court));
        Booking::first()->update(['status' => 'rejected']);

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }

    // T15: slot yang diblokir admin tidak bisa dipesan
    public function test_slot_diblokir_tidak_bisa_dipesan(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser('admin'))->post(route('admin.blocks.store'), [
            'court_id' => $court->id, 'booking_date' => today()->addDay()->toDateString(),
            'start_hour' => 10, 'duration' => 2, 'notes' => 'Perawatan lantai',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->makeUser())
            ->post(route('bookings.store'), $this->payload($court))
            ->assertSessionHasErrors('start_hour');
    }

    // T16: pelanggan hanya bisa membatalkan pesanannya sendiri
    public function test_tidak_bisa_membatalkan_pesanan_orang_lain(): void
    {
        $court = $this->makeCourt();
        $this->actingAs($this->makeUser())->post(route('bookings.store'), $this->payload($court));

        $this->actingAs($this->makeUser())
            ->patch(route('bookings.cancel', Booking::first()))
            ->assertForbidden();
    }

    // T17: lobby sparing hanya menampilkan booking Approved
    public function test_lobby_hanya_menampilkan_booking_approved(): void
    {
        $court = $this->makeCourt();
        $user  = $this->makeUser();

        foreach ([['FC Terkonfirmasi', 'approved', 10], ['FC Menunggu', 'pending', 14]] as [$team, $status, $hour]) {
            $b = Booking::create([
                'code' => 'BK-T-' . $hour, 'user_id' => $user->id, 'court_id' => $court->id,
                'booking_date' => today()->addDay(), 'start_hour' => $hour, 'duration' => 1,
                'total_price' => 100000, 'status' => $status, 'find_opponent' => true,
            ]);
            Matchmaking::create([
                'booking_id' => $b->id, 'user_id' => $user->id, 'team_name' => $team,
                'skill_level' => 'menengah', 'whatsapp' => '081234567890',
            ]);
        }

        $this->get(route('matchmaking.index'))
            ->assertOk()
            ->assertSee('FC Terkonfirmasi')
            ->assertDontSee('FC Menunggu');
    }

    // T18: tautan WhatsApp memakai format 62xxx
    public function test_tautan_whatsapp_berformat_internasional(): void
    {
        $court = $this->makeCourt();
        $user  = $this->makeUser();
        $b = Booking::create([
            'code' => 'BK-T-WA', 'user_id' => $user->id, 'court_id' => $court->id,
            'booking_date' => today()->addDay(), 'start_hour' => 9, 'duration' => 1,
            'total_price' => 100000, 'status' => 'approved',
        ]);
        $m = Matchmaking::create([
            'booking_id' => $b->id, 'user_id' => $user->id, 'team_name' => 'FC WA',
            'skill_level' => 'pemula', 'whatsapp' => '081234567890',
        ]);

        $this->assertStringContainsString('https://wa.me/6281234567890', $m->whatsapp_link);
    }

    // T19: halaman detail lapangan menampilkan grid jam
    public function test_halaman_detail_lapangan_menampilkan_jam(): void
    {
        $court = $this->makeCourt();

        $this->get(route('courts.show', $court))->assertOk();
    }

    // T20: pendaftaran selalu menghasilkan role user
    public function test_pendaftaran_selalu_role_user(): void
    {
        $this->post(route('register'), [
            'name' => 'Sari', 'email' => 'sari@example.test', 'phone' => '0811111111',
            'password' => 'rahasia1', 'password_confirmation' => 'rahasia1', 'role' => 'admin',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'sari@example.test', 'role' => 'user']);
    }

    // T21: halaman pesanan memisahkan "Akan datang" dan "Riwayat"
    public function test_pesanan_dipisah_akan_datang_dan_riwayat(): void
    {
        $court = $this->makeCourt();
        $user  = $this->makeUser();

        foreach ([['BK-UP', 2], ['BK-OLD', -3]] as [$code, $offset]) {
            Booking::create([
                'code' => $code, 'user_id' => $user->id, 'court_id' => $court->id,
                'booking_date' => today()->addDays($offset), 'start_hour' => 10, 'duration' => 1,
                'total_price' => 100000, 'status' => 'approved',
            ]);
        }

        $this->actingAs($user)->get(route('bookings.index'))
            ->assertOk()->assertSee('BK-UP')->assertDontSee('BK-OLD');

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history']))
            ->assertOk()->assertSee('BK-OLD')->assertDontSee('BK-UP');
    }

    // T22: riwayat tidak menampilkan pesanan milik user lain
    public function test_riwayat_tidak_menampilkan_pesanan_user_lain(): void
    {
        $court = $this->makeCourt();
        $other = $this->makeUser();

        Booking::create([
            'code' => 'BK-ORANG-LAIN', 'user_id' => $other->id, 'court_id' => $court->id,
            'booking_date' => today()->subDays(2), 'start_hour' => 10, 'duration' => 1,
            'total_price' => 100000, 'status' => 'approved',
        ]);

        $this->actingAs($this->makeUser())
            ->get(route('bookings.index', ['tab' => 'history']))
            ->assertOk()->assertDontSee('BK-ORANG-LAIN');
    }

    // T23: filter status pada tab Riwayat
    public function test_filter_status_pada_riwayat(): void
    {
        $court = $this->makeCourt();
        $user  = $this->makeUser();

        foreach ([['BK-REJ', 'rejected'], ['BK-CAN', 'cancelled']] as [$code, $status]) {
            Booking::create([
                'code' => $code, 'user_id' => $user->id, 'court_id' => $court->id,
                'booking_date' => today()->subDays(4), 'start_hour' => 12, 'duration' => 1,
                'total_price' => 100000, 'status' => $status,
            ]);
        }

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history', 'status' => 'rejected']))
            ->assertSee('BK-REJ')->assertDontSee('BK-CAN');
    }
}
