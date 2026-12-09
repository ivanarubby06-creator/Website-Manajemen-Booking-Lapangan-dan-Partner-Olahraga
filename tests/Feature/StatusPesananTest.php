<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Tes status pesanan yang mengikuti tanggal main (tanpa mengubah kolom status di database)
class StatusPesananTest extends TestCase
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

    private function makeBooking(User $user, Court $court, array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'code' => 'BK-ST-' . ++$this->kode,
            'user_id' => $user->id, 'court_id' => $court->id,
            'booking_date' => today()->subDays(3), 'start_hour' => 10, 'duration' => 2,
            'total_price' => 200000, 'status' => 'pending', 'payment_expires_at' => null,
        ], $extra));
    }

    // S01: display_status mengikuti aturan, status di database tidak berubah
    public function test_display_status_mengikuti_tanggal_main(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();

        $lewat = fn (string $status, array $extra = []) => $this->makeBooking($user, $court, array_merge(['status' => $status], $extra));

        $this->assertSame('selesai', $lewat('approved')->display_status);
        $this->assertSame('batal', $lewat('pending')->display_status);
        $this->assertSame('batal', $lewat('rejected')->display_status);
        $this->assertSame('batal', $lewat('cancelled')->display_status);
        $this->assertSame('batal', $lewat('pending', ['payment_expires_at' => now()->subHour()])->display_status);
        $this->assertSame('blocked', $lewat('blocked')->display_status);

        $depan = fn (string $status, array $extra = []) => $this->makeBooking($user, $court, array_merge(['status' => $status, 'booking_date' => today()->addDay()], $extra));

        $this->assertSame('approved', $depan('approved')->display_status);
        $this->assertSame('pending', $depan('pending')->display_status);
        $this->assertSame('rejected', $depan('rejected')->display_status);
        $this->assertSame('kedaluwarsa', $depan('pending', ['payment_expires_at' => now()->subMinute()])->display_status);

        // Hari ini belum dianggap lewat
        $this->assertSame('approved', $this->makeBooking($user, $court, ['status' => 'approved', 'booking_date' => today()])->display_status);

        // Kolom status tidak disentuh
        $this->assertSame(0, Booking::where('status', 'selesai')->orWhere('status', 'batal')->count());
    }

    // S02: canPay false jika tanggal main lewat
    public function test_can_pay_false_jika_tanggal_lewat(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();

        $this->assertFalse($this->makeBooking($user, $court)->canPay());
        $this->assertTrue($this->makeBooking($user, $court, ['booking_date' => today()->addDay(), 'payment_expires_at' => now()->addHour()])->canPay());
    }

    // S03: riwayat pelanggan menampilkan "Selesai" untuk approved lewat
    public function test_pelanggan_melihat_selesai_untuk_approved_lewat(): void
    {
        $user = $this->makeUser();
        $this->makeBooking($user, $this->makeCourt(), ['code' => 'BK-SELESAI', 'status' => 'approved', 'payment_proof' => 'payment-proofs/a.jpg']);

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('BK-SELESAI')
            ->assertSee('>Selesai</span>', false)
            ->assertDontSee('>Lunas</span>', false);
    }

    // S04: riwayat pelanggan menampilkan "Batal" untuk pending lewat
    public function test_pelanggan_melihat_batal_untuk_pending_lewat(): void
    {
        $user = $this->makeUser();
        $this->makeBooking($user, $this->makeCourt(), ['code' => 'BK-BATAL']);

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('BK-BATAL')
            ->assertSee('>Batal</span>', false)
            ->assertDontSee('>Kedaluwarsa</span>', false)
            ->assertDontSee('Bayar sekarang');
    }

    // S05: label untuk tanggal yang belum lewat tetap seperti sebelumnya
    public function test_label_tanggal_depan_tidak_berubah(): void
    {
        $user = $this->makeUser();
        $court = $this->makeCourt();
        $this->makeBooking($user, $court, ['code' => 'BK-LUNAS', 'status' => 'approved', 'booking_date' => today()->addDay(), 'payment_proof' => 'payment-proofs/a.jpg']);
        $this->makeBooking($user, $court, ['code' => 'BK-MENUNGGU', 'start_hour' => 14, 'booking_date' => today()->addDay(), 'payment_expires_at' => now()->addHour()]);

        $this->actingAs($user)->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('>Lunas</span>', false)
            ->assertSee('>Menunggu bayar</span>', false)
            ->assertDontSee('>Selesai</span>', false);
    }

    // S06: filter Selesai dan Batal di riwayat, filter lama tetap jalan
    public function test_filter_selesai_dan_batal(): void
    {
        $user = $this->makeUser();
        $court = $this->makeCourt();
        $this->makeBooking($user, $court, ['code' => 'BK-F-OK', 'status' => 'approved', 'start_hour' => 8]);
        $this->makeBooking($user, $court, ['code' => 'BK-F-PEND', 'status' => 'pending', 'start_hour' => 10]);
        $this->makeBooking($user, $court, ['code' => 'BK-F-REJ', 'status' => 'rejected', 'start_hour' => 12]);
        $this->makeBooking($user, $court, ['code' => 'BK-F-CAN', 'status' => 'cancelled', 'start_hour' => 14]);

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history']))
            ->assertSee('value="selesai"', false)->assertSee('value="batal"', false);

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history', 'status' => 'selesai']))
            ->assertSee('BK-F-OK')->assertDontSee('BK-F-PEND')->assertDontSee('BK-F-REJ')->assertDontSee('BK-F-CAN');

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history', 'status' => 'batal']))
            ->assertDontSee('BK-F-OK')->assertSee('BK-F-PEND')->assertSee('BK-F-REJ')->assertSee('BK-F-CAN');

        $this->actingAs($user)->get(route('bookings.index', ['tab' => 'history', 'status' => 'rejected']))
            ->assertSee('BK-F-REJ')->assertDontSee('BK-F-CAN')->assertDontSee('BK-F-OK');
    }

    // S07: daftar pesanan admin memakai display_status
    public function test_admin_melihat_selesai_dan_batal(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $this->makeBooking($user, $court, ['status' => 'approved', 'start_hour' => 8, 'payment_proof' => 'payment-proofs/a.jpg']);
        $this->makeBooking($user, $court, ['status' => 'pending', 'start_hour' => 12]);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.bookings'))
            ->assertOk()
            ->assertSee('>Selesai</span>', false)
            ->assertSee('>Batal</span>', false);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.bookings', ['status' => 'selesai']))
            ->assertOk()->assertSee('>Selesai</span>', false)->assertDontSee('>Batal</span>', false);
    }

    // S08: approve pada tanggal lewat ditolak dengan pesan, status tidak berubah
    public function test_konfirmasi_tanggal_lewat_ditolak(): void
    {
        $booking = $this->makeBooking($this->makeUser(), $this->makeCourt(), ['payment_proof' => 'payment-proofs/a.jpg']);

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.bookings.approve', $booking))
            ->assertSessionHas('error', 'Tanggal main sudah lewat, pesanan tidak bisa dikonfirmasi.');

        $this->assertSame('pending', $booking->fresh()->status);
    }

    // S09: approve pada tanggal yang belum lewat tetap berhasil
    public function test_konfirmasi_tanggal_depan_tetap_berhasil(): void
    {
        $booking = $this->makeBooking($this->makeUser(), $this->makeCourt(), ['booking_date' => today(), 'payment_proof' => 'payment-proofs/a.jpg']);

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.bookings.approve', $booking))
            ->assertSessionHas('success');

        $this->assertSame('approved', $booking->fresh()->status);
    }

    // S10: dashboard hanya memuat pesanan menunggu dengan tanggal hari ini atau setelahnya
    public function test_dashboard_hanya_menampilkan_menunggu_tanggal_belum_lewat(): void
    {
        $court = $this->makeCourt();
        $user = $this->makeUser();
        $this->makeBooking($user, $court, ['booking_date' => today()->subDay(), 'payment_proof' => 'payment-proofs/a.jpg']);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))
            ->assertOk()->assertSee('Tidak ada pesanan yang menunggu.');

        $this->makeBooking($user, $court, ['booking_date' => today(), 'start_hour' => 15, 'payment_proof' => 'payment-proofs/b.jpg']);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))
            ->assertOk()->assertDontSee('Tidak ada pesanan yang menunggu.');
    }

    // S11: halaman bayar tanggal lewat tidak menampilkan form dan tidak bisa mengunggah bukti
    public function test_bayar_tanggal_lewat_tidak_bisa_unggah_bukti(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();
        $booking = $this->makeBooking($user, $this->makeCourt());

        $this->actingAs($user)->get(route('bookings.pay', $booking))
            ->assertOk()
            ->assertSee('Tanggal main sudah lewat')
            ->assertDontSee('Kirim bukti pembayaran');

        $this->actingAs($user)
            ->post(route('bookings.proof', $booking), ['proof' => UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'), 'payment_method' => 'bca'])
            ->assertSessionHas('error');

        $this->assertNull($booking->fresh()->payment_proof);
        $this->assertSame('pending', $booking->fresh()->status);
    }
}
