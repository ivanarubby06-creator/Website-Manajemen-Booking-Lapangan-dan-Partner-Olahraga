<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

// Tes fitur akun: profil, ganti kata sandi, lupa sandi, dan kelola admin
class AkunTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'phone' => '081234567890'], $extra));
    }

    // A01: tamu tidak bisa membuka profil
    public function test_tamu_diarahkan_ke_masuk_saat_buka_profil(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
    }

    // A02: admin dan pelanggan sama-sama bisa membuka profil
    public function test_admin_dan_pelanggan_bisa_buka_profil(): void
    {
        $this->actingAs($this->makeUser('user'))->get(route('profile.show'))->assertOk()->assertSee('Ganti kata sandi');
        $this->actingAs($this->makeUser('admin'))->get(route('profile.show'))->assertOk()->assertSee('Ganti kata sandi');
    }

    // A03: ubah data profil
    public function test_ubah_profil(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => 'baru@example.test', 'phone' => '0899999999',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Nama Baru', 'email' => 'baru@example.test']);
    }

    // A04: email harus unik
    public function test_email_profil_harus_unik(): void
    {
        $lain = $this->makeUser();

        $this->actingAs($this->makeUser())
            ->put(route('profile.update'), ['name' => 'X', 'email' => $lain->email, 'phone' => '0811'])
            ->assertSessionHasErrors('email');
    }

    // A05: ganti kata sandi (user dan admin)
    public function test_ganti_kata_sandi_berhasil(): void
    {
        foreach (['user', 'admin'] as $role) {
            $user = $this->makeUser($role);

            $this->actingAs($user)->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1',
            ])->assertSessionHasNoErrors();

            $this->assertTrue(Hash::check('sandibaru1', $user->fresh()->password));
        }
    }

    // A06: kata sandi lama salah ditolak
    public function test_kata_sandi_lama_salah_ditolak(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'salah',
            'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    // A07: profil hanya menampilkan riwayat milik sendiri
    public function test_profil_hanya_menampilkan_riwayat_sendiri(): void
    {
        $court = Court::create(['name' => 'Futsal A', 'type' => 'futsal', 'price_per_hour' => 100000, 'open_hour' => 8, 'close_hour' => 22]);
        $saya  = $this->makeUser();
        $lain  = $this->makeUser();

        foreach ([[$saya, 'Futsal-Saya', 10], [$lain, 'Futsal-Lain', 12]] as [$u, $code, $hour]) {
            Booking::create([
                'code' => $code, 'user_id' => $u->id, 'court_id' => $court->id,
                'booking_date' => today()->addDay(), 'start_hour' => $hour, 'duration' => 1,
                'total_price' => 100000, 'status' => 'approved',
            ]);
        }

        $this->actingAs($saya)->get(route('profile.show'))
            ->assertOk()->assertSee('10:00')->assertDontSee('12:00');
    }

    // A08: halaman masuk punya tautan "Lupa kata sandi?"
    public function test_halaman_masuk_punya_tautan_lupa_sandi(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Lupa kata sandi?')->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk();
    }

    // A09: permintaan reset mengirim email ke akun terdaftar
    public function test_lupa_sandi_mengirim_email_reset(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    // A10: email tidak terdaftar tidak membocorkan informasi
    public function test_lupa_sandi_email_tak_terdaftar_tetap_netral(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidak.ada@example.test'])->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    // A11: reset dengan token valid mengganti kata sandi
    public function test_reset_sandi_dengan_token_valid(): void
    {
        $user  = $this->makeUser();
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'sandireset1', 'password_confirmation' => 'sandireset1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('sandireset1', $user->fresh()->password));
    }

    // A12: token palsu ditolak
    public function test_reset_sandi_token_palsu_ditolak(): void
    {
        $user = $this->makeUser();

        $this->post(route('password.update'), [
            'token' => 'token-palsu', 'email' => $user->email,
            'password' => 'sandireset1', 'password_confirmation' => 'sandireset1',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    // A13: admin menambah admin baru
    public function test_admin_bisa_menambah_admin(): void
    {
        $this->actingAs($this->makeUser('admin'))->post(route('admin.users.store'), [
            'name' => 'Admin Baru', 'email' => 'adminbaru@example.test', 'phone' => '0811', 'password' => 'rahasia1',
        ])->assertSessionHasNoErrors();

        $baru = User::where('email', 'adminbaru@example.test')->first();
        $this->assertSame('admin', $baru->role);
        $this->assertTrue(Hash::check('rahasia1', $baru->password));
    }

    // A14: pelanggan tidak boleh menambah admin atau membuka halaman pengguna
    public function test_pelanggan_tidak_bisa_kelola_pengguna(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.store'), [
            'name' => 'X', 'email' => 'x@example.test', 'password' => 'rahasia1',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    // A15: admin mereset kata sandi akun yang lupa
    public function test_admin_bisa_reset_sandi_pengguna(): void
    {
        $lupa = $this->makeUser('user');

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.users.password', $lupa), ['password' => 'sementara1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('sementara1', $lupa->fresh()->password));
    }

    // A16: admin bisa mengubah peran akun lain, tetapi tidak akunnya sendiri
    public function test_ubah_peran_dan_proteksi_diri_sendiri(): void
    {
        $admin = $this->makeUser('admin');
        $user  = $this->makeUser('user');

        $this->actingAs($admin)->patch(route('admin.users.role', $user));
        $this->assertSame('admin', $user->fresh()->role);

        $this->actingAs($admin)->patch(route('admin.users.role', $admin))->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    // A17: halaman daftar pengguna tampil untuk admin
    public function test_admin_bisa_lihat_daftar_pengguna(): void
    {
        $this->makeUser('user', ['name' => 'Pelanggan Contoh']);

        $this->actingAs($this->makeUser('admin'))->get(route('admin.users.index'))
            ->assertOk()->assertSee('Pelanggan Contoh')->assertSee('Tambah admin baru');
    }
}
