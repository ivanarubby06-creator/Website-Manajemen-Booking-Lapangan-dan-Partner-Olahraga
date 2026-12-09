<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Tes fitur pembayaran: metode bayar, batas waktu, kedaluwarsa, dan bukti bayar
class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private int $kode = 0;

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

    // Membuat pesanan langsung di basis data, dengan kolom pembayaran yang bisa diatur
    private function makeBooking(User $user, Court $court, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'code' => 'BK-PB-' . ++$this->kode,
            'user_id' => $user->id, 'court_id' => $court->id,
            'booking_date' => today()->addDay(), 'start_hour' => 10, 'duration' => 2,
            'total_price' => 200000, 'status' => 'pending',
            'payment_expires_at' => now()->addMinutes(60),
        ], $extra));
    }

    // PB01: pesanan baru diberi batas waktu bayar sesuai konfigurasi
    public function test_pesanan_baru_punya_batas_waktu_bayar(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())->post(route('bookings.store'), [
            'court_id' => $court->id, 'booking_date' => today()->addDay()->toDateString(),
            'start_hour' => 10, 'duration' => 2,
        ]);

        $booking = Booking::first();
        $this->assertNotNull($booking->payment_expires_at);
        $this->assertEqualsWithDelta(
            now()->addMinutes(config('payment.deadline_minutes'))->timestamp,
            $booking->payment_expires_at->timestamp,
            60
        );
    }

    // PB02: pesanan pending yang belum kedaluwarsa tetap menahan slot
    public function test_pending_belum_kedaluwarsa_menahan_slot(): void
    {
        $court = $this->makeCourt();
        $this->makeBooking($this->makeUser(), $court);

        $this->assertTrue(Booking::hasConflict($court->id, today()->addDay()->toDateString(), 10, 2));
    }

    // PB03: pending yang sudah lewat batas bayar tanpa bukti melepas slotnya
    public function test_pending_kedaluwarsa_melepas_slot(): void
    {
        $court = $this->makeCourt();
        $this->makeBooking($this->makeUser(), $court, ['payment_expires_at' => now()->subMinute()]);

        $this->assertFalse(Booking::hasConflict($court->id, today()->addDay()->toDateString(), 10, 2));

        // Jam yang sama bisa dipesan pelanggan lain
        $this->actingAs($this->makeUser())->post(route('bookings.store'), [
            'court_id' => $court->id, 'booking_date' => today()->addDay()->toDateString(),
            'start_hour' => 10, 'duration' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Booking::count());
    }

    // PB04: pesanan lama tanpa batas waktu (null) tetap menahan slot
    public function test_pesanan_tanpa_batas_waktu_tetap_menahan_slot(): void
    {
        $court = $this->makeCourt();
        $this->makeBooking($this->makeUser(), $court, ['payment_expires_at' => null]);

        $this->assertTrue(Booking::hasConflict($court->id, today()->addDay()->toDateString(), 10, 2));
    }

    // PB05: grid jam di halaman lapangan menampilkan jam yang kedaluwarsa sebagai kosong
    public function test_grid_jam_membebaskan_slot_kedaluwarsa(): void
    {
        $court = $this->makeCourt();
        $date = today()->addDay()->toDateString();
        $this->makeBooking($this->makeUser(), $court, ['payment_expires_at' => now()->subMinute()]);

        $jam10 = collect($court->slotsFor($date))->firstWhere('hour', 10);
        $this->assertSame('free', $jam10['status']);
    }

    // PB06: bukti bayar tidak bisa dikirim setelah batas waktu lewat
    public function test_bukti_ditolak_setelah_batas_waktu(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $booking = $this->makeBooking($user, $court, ['payment_expires_at' => now()->subMinute()]);

        $this->actingAs($user)
            ->post(route('bookings.proof', $booking), ['proof' => UploadedFile::fake()->create('bukti.pdf', 100), 'payment_method' => 'bca'])
            ->assertSessionHas('error');

        $this->assertNull($booking->fresh()->payment_proof);
    }

    // PB07: bukti yang terkirim menyimpan metode dan mengunci slot (batas waktu dihapus)
    public function test_bukti_menyimpan_metode_dan_mengunci_slot(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $booking = $this->makeBooking($user, $court);

        $this->actingAs($user)
            ->post(route('bookings.proof', $booking), ['proof' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'), 'payment_method' => 'dana'])
            ->assertSessionHasNoErrors();

        $fresh = $booking->fresh();
        $this->assertSame('dana', $fresh->payment_method);
        $this->assertNull($fresh->payment_expires_at);
        $this->assertFalse($fresh->isPaymentExpired());
    }

    // PB08: metode bayar di luar daftar ditolak
    public function test_metode_tidak_dikenal_ditolak(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $booking = $this->makeBooking($user, $court);

        $this->actingAs($user)
            ->post(route('bookings.proof', $booking), ['proof' => UploadedFile::fake()->create('bukti.pdf', 100), 'payment_method' => 'bitcoin'])
            ->assertSessionHasErrors('payment_method');
    }

    // PB09: halaman pembayaran menampilkan nomor rekening, dan hanya untuk pemilik pesanan
    public function test_halaman_bayar_hanya_untuk_pemilik(): void
    {
        $court = $this->makeCourt();
        $owner = $this->makeUser();
        $booking = $this->makeBooking($owner, $court);

        $this->actingAs($owner)->get(route('bookings.pay', $booking))
            ->assertOk()
            ->assertSee(config('payment.methods.bca.account'))
            ->assertSee('Kirim bukti pembayaran');

        $this->actingAs($this->makeUser())->get(route('bookings.pay', $booking))->assertForbidden();
    }

    // PB10: pesanan kedaluwarsa masuk Riwayat, bukan Akan datang
    public function test_pesanan_kedaluwarsa_masuk_riwayat(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $this->makeBooking($user, $court, ['code' => 'BK-EXP-1', 'payment_expires_at' => now()->subMinute()]);

        $this->actingAs($user)->get(route('bookings.index'))->assertOk()->assertDontSee('BK-EXP-1');
        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history']))->assertOk()->assertSee('BK-EXP-1');
    }

    // PB11: daftar menunggu konfirmasi admin tidak memuat pesanan yang kedaluwarsa
    public function test_admin_tidak_melihat_pesanan_kedaluwarsa_menunggu(): void
    {
        $court = $this->makeCourt();
        $this->makeBooking($this->makeUser(), $court, ['payment_expires_at' => now()->subMinute()]);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada pesanan yang menunggu.');
    }

    // PB12: daftar pesanan admin menandai pesanan kedaluwarsa dan menampilkan metode bayar
    public function test_admin_melihat_status_kedaluwarsa_dan_metode(): void
    {
        $court = $this->makeCourt();
        $this->makeBooking($this->makeUser(), $court, ['payment_expires_at' => now()->subMinute()]);
        $this->makeBooking($this->makeUser(), $court, [
            'start_hour' => 14, 'payment_method' => 'mandiri', 'payment_proof' => 'payment-proofs/x.pdf',
        ]);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('Kedaluwarsa')
            ->assertSee('Transfer Mandiri');
    }

    // PB13: beranda menampilkan papan skor dan katalog lapangan
    public function test_beranda_menampilkan_papan_skor(): void
    {
        $this->makeCourt();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Slot kosong hari ini')
            ->assertSee('Futsal A');
    }

    // PB14: riwayat menampilkan tiga tahap pembayaran dengan benar
    public function test_riwayat_menampilkan_tahap_pembayaran(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $this->makeBooking($user, $court, ['code' => 'BK-BAYAR', 'start_hour' => 8]);
        $this->makeBooking($user, $court, ['code' => 'BK-VERIF', 'start_hour' => 12, 'payment_proof' => 'payment-proofs/a.jpg', 'payment_method' => 'bca', 'payment_expires_at' => null]);
        $this->makeBooking($user, $court, ['code' => 'BK-LUNAS', 'start_hour' => 16, 'status' => 'approved', 'payment_proof' => 'payment-proofs/b.jpg', 'payment_expires_at' => null]);

        $bayar = Booking::where('code', 'BK-BAYAR')->first();

        $this->actingAs($user)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Menunggu bayar')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Lunas')
            ->assertSee('data-deadline', false)
            ->assertSee(route('bookings.pay', $bayar));
    }

    // PB15: halaman lapangan menyiapkan ringkasan harga untuk skrip
    public function test_halaman_lapangan_punya_ringkasan_harga(): void
    {
        $court = $this->makeCourt();

        $this->actingAs($this->makeUser())->get(route('courts.show', $court))
            ->assertOk()
            ->assertSee('data-price="100000"', false)
            ->assertSee('data-summary-total', false);
    }
}
