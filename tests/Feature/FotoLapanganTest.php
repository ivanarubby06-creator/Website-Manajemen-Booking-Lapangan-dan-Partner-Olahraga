<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Tes foto lapangan di panel admin dan tampilannya di halaman publik
class FotoLapanganTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Futsal Foto', 'type' => 'futsal', 'price_per_hour' => 100000,
            'open_hour' => 8, 'close_hour' => 22, 'is_active' => 1,
        ], $extra);
    }

    private function makeCourt(array $extra = []): Court
    {
        return Court::create(array_merge([
            'name' => 'Futsal A', 'type' => 'futsal', 'price_per_hour' => 100000,
            'open_hour' => 8, 'close_hour' => 22,
        ], $extra));
    }

    // F01: admin bisa mengunggah foto saat menambah lapangan
    public function test_admin_bisa_unggah_foto_saat_tambah(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())
            ->post(route('admin.courts.store'), $this->payload(['image' => UploadedFile::fake()->image('lap.jpg', 800, 600)]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.courts.index'));

        $court = Court::where('name', 'Futsal Foto')->firstOrFail();
        $this->assertNotNull($court->image);
        $this->assertStringStartsWith('courts/', $court->image);
        Storage::disk('public')->assertExists($court->image);
        $this->assertNotNull($court->image_url);
    }

    // F02: admin mengganti foto, berkas lama terhapus
    public function test_ganti_foto_menghapus_berkas_lama(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['image' => UploadedFile::fake()->image('lama.jpg')]));
        $lama = $court->fresh()->image;
        Storage::disk('public')->assertExists($lama);

        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['image' => UploadedFile::fake()->image('baru.png')]))
            ->assertSessionHasNoErrors();

        $baru = $court->fresh()->image;
        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    // F03: update tanpa berkas baru mempertahankan foto
    public function test_update_tanpa_berkas_mempertahankan_foto(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $court = $this->makeCourt();
        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]));
        $path = $court->fresh()->image;

        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['name' => 'Nama Baru']));

        $this->assertSame($path, $court->fresh()->image);
        Storage::disk('public')->assertExists($path);
    }

    // F04: centang "Hapus foto" menghapus foto tanpa mengganti
    public function test_hapus_foto_tanpa_mengganti(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $court = $this->makeCourt();
        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]));
        $path = $court->fresh()->image;

        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['remove_image' => 1]))
            ->assertSessionHasNoErrors();

        $this->assertNull($court->fresh()->image);
        $this->assertNull($court->fresh()->image_url);
        Storage::disk('public')->assertMissing($path);
    }

    // F05: berkas bukan gambar atau di atas 3 MB ditolak
    public function test_foto_tidak_valid_ditolak(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.courts.store'), $this->payload(['image' => UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('image');

        $this->actingAs($admin)->post(route('admin.courts.store'), $this->payload(['image' => UploadedFile::fake()->image('besar.jpg')->size(3073)]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Court::count());
    }

    // F06: form punya enctype multipart, daftar menampilkan "Belum ada foto" atau thumbnail
    public function test_form_dan_daftar_admin(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $court = $this->makeCourt();

        $this->actingAs($admin)->get(route('admin.courts.create'))
            ->assertOk()->assertSee('multipart/form-data', false)->assertSee('Foto lapangan');

        $this->actingAs($admin)->get(route('admin.courts.index'))->assertOk()->assertSee('Belum ada foto');

        $this->actingAs($admin)->put(route('admin.courts.update', $court), $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]));
        $url = $court->fresh()->image_url;

        $this->actingAs($admin)->get(route('admin.courts.index'))->assertOk()->assertSee($url, false)->assertDontSee('Belum ada foto');
        $this->actingAs($admin)->get(route('admin.courts.edit', $court))->assertOk()->assertSee($url, false)->assertSee('Hapus foto');
    }

    // F07: halaman publik memakai <img> jika ada foto, SVG jika tidak
    public function test_halaman_publik_memakai_foto_atau_svg(): void
    {
        Storage::fake('public');
        $court = $this->makeCourt();

        $this->get(route('home'))->assertOk()->assertSee('court-art', false)->assertDontSee('object-cover', false);
        $this->get(route('courts.show', $court))->assertOk()->assertSee('court-art', false);

        $court->update(['image' => UploadedFile::fake()->image('a.jpg')->store('courts', 'public')]);
        $url = $court->fresh()->image_url;

        $this->get(route('home'))->assertOk()->assertSee($url, false)->assertSee('object-cover', false);
        $this->get(route('courts.show', $court))->assertOk()->assertSee($url, false)->assertSee('object-cover', false);
    }

    // F08: pelanggan dan tamu tidak bisa mengakses rute admin lapangan
    public function test_pelanggan_tidak_bisa_akses_rute_admin(): void
    {
        $court = $this->makeCourt();
        $user = User::factory()->create(['role' => 'user']);
        $foto = UploadedFile::fake()->image('a.jpg');

        $this->actingAs($user)->get(route('admin.courts.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.courts.store'), $this->payload(['image' => $foto]))->assertForbidden();
        $this->actingAs($user)->put(route('admin.courts.update', $court), $this->payload(['remove_image' => 1]))->assertForbidden();

        auth()->logout();
        $this->get(route('admin.courts.index'))->assertRedirect(route('login'));
    }
}
