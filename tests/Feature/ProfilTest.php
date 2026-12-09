<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $user, string $code, string $status = 'approved'): Booking
    {
        $court = Court::firstOrCreate(['name' => 'Futsal A'], [
            'type' => 'futsal', 'price_per_hour' => 100000, 'open_hour' => 8, 'close_hour' => 22,
        ]);

        return Booking::create([
            'code' => $code, 'user_id' => $user->id, 'court_id' => $court->id,
            'booking_date' => today()->addDay(), 'start_hour' => 10, 'duration' => 1,
            'total_price' => 100000, 'status' => $status,
        ]);
    }

    // P01: tamu diarahkan ke halaman masuk
    public function test_tamu_tidak_bisa_membuka_profil(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    // P02: profil menampilkan riwayat milik sendiri saja
    public function test_profil_hanya_menampilkan_riwayat_sendiri(): void
    {
        $saya  = User::factory()->create(['role' => 'user']);
        $orang = User::factory()->create(['role' => 'user']);
        $this->makeBooking($saya, 'BK-SAYA-1');
        $this->makeBooking($orang, 'BK-ORANG-1');

        $this->actingAs($saya)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('BK-SAYA-1')
            ->assertDontSee('BK-ORANG-1');
    }

    // P03: filter status pada riwayat
    public function test_riwayat_bisa_difilter_status(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->makeBooking($user, 'BK-OK-1', 'approved');
        $this->makeBooking($user, 'BK-BATAL-1', 'cancelled');

        $this->actingAs($user)->get(route('profile.show', ['status' => 'cancelled']))
            ->assertSee('BK-BATAL-1')
            ->assertDontSee('BK-OK-1');
    }

    // P04: ubah data diri
    public function test_pengguna_bisa_mengubah_profil(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => 'baru@example.test', 'phone' => '081299990000',
        ])->assertRedirect(route('profile.show'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Baru', 'phone' => '081299990000']);
    }

    // P05: email tidak boleh sama dengan pengguna lain
    public function test_email_harus_unik(): void
    {
        $lain = User::factory()->create(['role' => 'user']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'X', 'email' => $lain->email, 'phone' => '0811',
        ])->assertSessionHasErrors('email');
    }

    // P06: ganti kata sandi dengan sandi lama yang benar
    public function test_ganti_kata_sandi_berhasil(): void
    {
        $user = User::factory()->create(['role' => 'user']); // sandi factory: "password"

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1',
        ])->assertRedirect(route('profile.show'));

        $this->assertTrue(Hash::check('sandibaru1', $user->fresh()->password));
    }

    // P07: sandi lama salah ditolak
    public function test_ganti_kata_sandi_dengan_sandi_lama_salah_ditolak(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'salah', 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1',
        ])->assertSessionHasErrors('current_password', null, 'password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
