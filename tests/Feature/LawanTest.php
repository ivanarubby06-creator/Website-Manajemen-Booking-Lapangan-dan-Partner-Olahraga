<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\MatchRequest;
use App\Models\Matchmaking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Tes menu Cari Lawan: cari tim, ajukan jadi lawan, persetujuan kapten, keterangan "sudah ada lawan", lepas lawan
class LawanTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user'): User
    {
        return User::factory()->create(['role' => $role, 'phone' => '081234567890']);
    }

    private function makeCourt(string $type = 'futsal', string $name = 'Lapangan Uji'): Court
    {
        return Court::create(['name' => $name, 'type' => $type, 'price_per_hour' => 100000, 'open_hour' => 8, 'close_hour' => 22]);
    }

    // Tim yang sedang mencari lawan: booking Approved + matchmaking open
    private function makeTeam(User $owner, Court $court, string $team, string $level = 'menengah', int $hour = 10, int $dayOffset = 1): Matchmaking
    {
        $booking = Booking::create([
            'code' => 'BK-L-' . $team, 'user_id' => $owner->id, 'court_id' => $court->id,
            'booking_date' => today()->addDays($dayOffset), 'start_hour' => $hour, 'duration' => 1,
            'total_price' => 100000, 'status' => 'approved', 'find_opponent' => true,
        ]);

        return Matchmaking::create([
            'booking_id' => $booking->id, 'user_id' => $owner->id, 'team_name' => $team,
            'skill_level' => $level, 'whatsapp' => '081234567890',
        ]);
    }

    private function pick(User $by, Matchmaking $mm, string $team = 'TimPemilih')
    {
        return $this->actingAs($by)->post(route('opponents.store', $mm), [
            'team_name' => $team, 'skill_level' => 'menengah', 'whatsapp' => '081111111111', 'message' => 'Ayo main',
        ]);
    }

    // Kapten (pemilik tim) menyetujui sebuah pengajuan
    private function approve(User $host, MatchRequest $req)
    {
        return $this->actingAs($host)->patch(route('opponents.approve', $req));
    }

    // Pengajuan langsung disetujui kapten -> tim berstatus matched
    private function pickApproved(User $host, Matchmaking $mm, string $team = 'TimPemilih', ?User $by = null): MatchRequest
    {
        $this->pick($by ?? $this->makeUser(), $mm, $team);
        $req = MatchRequest::where('matchmaking_id', $mm->id)->where('team_name', $team)->firstOrFail();
        $this->approve($host, $req);

        return $req->fresh();
    }

    // L01: filter jenis olahraga
    public function test_lobby_filter_jenis_olahraga(): void
    {
        $host = $this->makeUser();
        $this->makeTeam($host, $this->makeCourt('futsal', 'Futsal X'), 'TimFutsalX', 'menengah', 9);
        $this->makeTeam($host, $this->makeCourt('badminton', 'Badminton Y'), 'TimBadmintonY', 'menengah', 11);

        $this->get(route('matchmaking.index', ['type' => 'badminton']))
            ->assertOk()->assertSee('TimBadmintonY')->assertDontSee('TimFutsalX');
        $this->get(route('matchmaking.index', ['type' => 'futsal']))
            ->assertSee('TimFutsalX')->assertDontSee('TimBadmintonY');
    }

    // L02: filter level dan cari nama tim
    public function test_lobby_filter_level_dan_cari_nama(): void
    {
        $host = $this->makeUser();
        $court = $this->makeCourt();
        $this->makeTeam($host, $court, 'TimPemula', 'pemula', 9);
        $this->makeTeam($host, $court, 'TimMahir', 'mahir', 11);

        $this->get(route('matchmaking.index', ['level' => 'mahir']))->assertSee('TimMahir')->assertDontSee('TimPemula');
        $this->get(route('matchmaking.index', ['q' => 'Pemula']))->assertSee('TimPemula')->assertDontSee('TimMahir');
    }

    // L03: mengajukan diri -> pengajuan pending, tim tetap mencari lawan
    public function test_ajukan_lawan_masih_menunggu_persetujuan(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');
        $pemilih = $this->makeUser();

        $this->pick($pemilih, $mm)->assertRedirect(route('matchmaking.index'));

        $this->assertSame('open', $mm->fresh()->status);
        $this->assertDatabaseHas('match_requests', [
            'matchmaking_id' => $mm->id, 'challenger_id' => $pemilih->id,
            'team_name' => 'TimPemilih', 'status' => 'pending',
        ]);
    }

    // L03b: kapten menyetujui -> lawan terpasang
    public function test_kapten_menyetujui_pengajuan(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');

        $req = $this->pickApproved($host, $mm);

        $this->assertSame('accepted', $req->status);
        $this->assertSame('matched', $mm->fresh()->status);
    }

    // L04: tidak bisa mengajukan ke tim sendiri
    public function test_tidak_bisa_mengajukan_ke_tim_sendiri(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimSaya');

        $this->pick($host, $mm)->assertSessionHas('error');

        $this->assertSame(0, MatchRequest::count());
        $this->assertSame('open', $mm->fresh()->status);
    }

    // L05: sebelum disetujui, user lain tetap bisa mengajukan; setelah disetujui, pengajuan lain ditolak
    public function test_banyak_pengajuan_sebelum_disetujui(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');

        $this->pick($this->makeUser(), $mm, 'Pemilih Pertama')->assertSessionHasNoErrors();
        $this->pick($this->makeUser(), $mm, 'Pemilih Kedua')->assertSessionHasNoErrors();
        $this->assertSame(2, MatchRequest::where('status', 'pending')->count());

        $this->approve($host, MatchRequest::where('team_name', 'Pemilih Kedua')->first());

        $this->assertSame('accepted', MatchRequest::where('team_name', 'Pemilih Kedua')->first()->status);
        $this->assertSame('rejected', MatchRequest::where('team_name', 'Pemilih Pertama')->first()->status);
        $this->pick($this->makeUser(), $mm, 'Pemilih Ketiga')->assertSessionHas('error');
        $this->assertSame(2, MatchRequest::count());
    }

    // L05b: satu user tidak bisa mengajukan dua kali ke tim yang sama
    public function test_tidak_bisa_mengajukan_dua_kali(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');
        $pemilih = $this->makeUser();

        $this->pick($pemilih, $mm);
        $this->pick($pemilih, $mm, 'TimLagi')->assertSessionHas('error');

        $this->assertSame(1, MatchRequest::count());
    }

    // L05c: kapten bisa menolak; hanya kapten yang boleh menyetujui/menolak
    public function test_tolak_dan_hak_akses_persetujuan(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $this->pick($this->makeUser(), $mm);
        $req = MatchRequest::first();
        $asing = $this->makeUser();

        $this->actingAs($asing)->patch(route('opponents.approve', $req))->assertForbidden();
        $this->actingAs($asing)->patch(route('opponents.reject', $req))->assertForbidden();

        $this->actingAs($host)->patch(route('opponents.reject', $req))->assertSessionHas('success');
        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertSame('open', $mm->fresh()->status);
    }

    // L06: tamu diarahkan masuk, admin ditolak
    public function test_tamu_dan_admin_tidak_bisa_memilih_lawan(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');

        $this->post(route('opponents.store', $mm), [])->assertRedirect(route('login'));
        $this->pick($this->makeUser('admin'), $mm)->assertForbidden();
        $this->assertSame(0, MatchRequest::count());
    }

    // L07: tim yang sudah ada lawan tetap tampil di Cari Lawan dengan keterangannya
    public function test_tim_yang_sudah_ada_lawan_tampil_dengan_keterangan(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimBerlawan');
        $this->pickApproved($host, $mm, 'TimLawanUnik');

        $this->get(route('matchmaking.index'))
            ->assertOk()
            ->assertSee('TimBerlawan')
            ->assertSee('Sudah ada lawan')
            ->assertSee('TimLawanUnik');
    }

    // L08: filter status (masih cari / sudah ada lawan)
    public function test_filter_status_lobby(): void
    {
        $court = $this->makeCourt();
        $host = $this->makeUser();
        $terbuka = $this->makeTeam($host, $court, 'TimTerbuka', 'menengah', 9);
        $penuh   = $this->makeTeam($host, $court, 'TimPenuh', 'menengah', 11);
        $this->pickApproved($host, $penuh);

        $this->get(route('matchmaking.index', ['status' => 'open']))->assertSee('TimTerbuka')->assertDontSee('TimPenuh');
        $this->get(route('matchmaking.index', ['status' => 'matched']))->assertSee('TimPenuh')->assertDontSee('TimTerbuka');
    }

    // L09: pemilih melepas pilihannya -> tim kembali mencari lawan
    public function test_pemilih_bisa_melepas_lawan(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $pemilih = $this->makeUser();
        $req = $this->pickApproved($host, $mm, 'TimPemilih', $pemilih);

        $this->actingAs($pemilih)->patch(route('opponents.release', $req))->assertSessionHas('success');

        $this->assertSame('cancelled', $req->fresh()->status);
        $this->assertSame('open', $mm->fresh()->status);
    }

    // L09b: pengaju membatalkan pengajuan yang belum disetujui -> tim tetap terbuka
    public function test_pengaju_membatalkan_pengajuan_pending(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');
        $pemilih = $this->makeUser();
        $this->pick($pemilih, $mm);
        $req = MatchRequest::first();

        $this->actingAs($pemilih)->patch(route('opponents.release', $req))->assertSessionHas('success');

        $this->assertSame('cancelled', $req->fresh()->status);
        $this->assertSame('open', $mm->fresh()->status);
    }

    // L10: pemilik tim juga bisa membuka lagi pencarian lawan
    public function test_pemilik_tim_bisa_buka_lagi_pencarian(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $this->pickApproved($host, $mm);

        $this->actingAs($host)->patch(route('matchmaking.reopen', $mm))->assertSessionHas('success');

        $this->assertSame('open', $mm->fresh()->status);
        $this->assertSame('cancelled', MatchRequest::first()->status);
    }

    // L11: orang lain tidak boleh melepas lawan atau membuka lagi
    public function test_orang_lain_tidak_bisa_melepas_atau_membuka_lagi(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $this->pickApproved($host, $mm);
        $asing = $this->makeUser();

        $this->actingAs($asing)->patch(route('opponents.release', MatchRequest::first()))->assertForbidden();
        $this->actingAs($asing)->patch(route('matchmaking.reopen', $mm))->assertForbidden();
        $this->assertSame('matched', $mm->fresh()->status);
    }

    // L12: setelah dilepas, tim bisa dipilih orang lain
    public function test_setelah_dilepas_bisa_dipilih_orang_lain(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $pertama = $this->makeUser();
        $this->pickApproved($host, $mm, 'Pemilih Pertama', $pertama);
        $this->actingAs($pertama)->patch(route('opponents.release', MatchRequest::first()));

        $this->pickApproved($host, $mm, 'Pemilih Baru');

        $this->assertSame('matched', $mm->fresh()->status);
        $this->assertSame('Pemilih Baru', $mm->acceptedRequest->team_name);
    }

    // L13: tim dengan jadwal yang sudah lewat tidak bisa dipilih
    public function test_tim_jadwal_lewat_tidak_bisa_dipilih(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimLewat', 'menengah', 9, -1);

        $this->pick($this->makeUser(), $mm)->assertSessionHas('error');
        $this->assertSame(0, MatchRequest::count());
    }

    // L14: halaman Lawan Saya menampilkan kedua sisi
    public function test_halaman_lawan_saya_menampilkan_kedua_sisi(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHostSaya');
        $pemilih = $this->makeUser();
        $this->pickApproved($host, $mm, 'TimPemilihUnik', $pemilih);

        $this->actingAs($host)->get(route('opponents.index'))
            ->assertOk()->assertSee('TimHostSaya')->assertSee('TimPemilihUnik')->assertSee('Sudah ada lawan');

        $this->actingAs($pemilih)->get(route('opponents.index'))
            ->assertOk()->assertSee('Melawan TimHostSaya');
    }

    // L15: tautan WhatsApp ke kedua kapten berformat internasional
    public function test_tautan_whatsapp_kedua_kapten(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');
        $this->pick($this->makeUser(), $mm);
        $req = MatchRequest::first();

        $this->assertStringContainsString('https://wa.me/6281111111111', $req->whatsapp_link);
        $this->assertStringContainsString('https://wa.me/6281234567890', $req->host_whatsapp_link);
    }

    // L16: nomor WhatsApp tidak terisi otomatis dari profil
    public function test_whatsapp_tidak_terisi_otomatis(): void
    {
        $mm = $this->makeTeam($this->makeUser(), $this->makeCourt(), 'TimHost');
        $user = User::factory()->create(['role' => 'user', 'phone' => '087700001111']);

        $this->actingAs($user)->get(route('matchmaking.index'))
            ->assertOk()->assertDontSee('087700001111');
    }

    // L17b: tandai sudah dapat lawan di luar aplikasi -> pengajuan yang menunggu ditolak
    public function test_tandai_manual_menolak_pengajuan_menunggu(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');
        $this->pick($this->makeUser(), $mm);

        $this->actingAs($host)->patch(route('matchmaking.close', $mm));

        $this->assertSame('rejected', MatchRequest::first()->status);
    }

    // L17c: Booking Saya tampil paling atas di Cari Lawan, lengkap dengan catatan lawan
    public function test_booking_saya_tampil_dengan_catatan_lawan(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHostSaya');
        $pemilih = $this->makeUser();
        $this->pick($pemilih, $mm, 'TimPengaju');

        $this->actingAs($host)->get(route('matchmaking.index'))
            ->assertOk()->assertSee('Booking saya')->assertSee('TimPengaju')->assertSee('Ayo main');

        $this->actingAs($pemilih)->get(route('matchmaking.index'))
            ->assertOk()->assertSee('Booking saya')->assertSee('Menunggu persetujuan');
    }

    // L17: tandai sudah dapat lawan manual, lalu buka lagi
    public function test_tandai_manual_lalu_buka_lagi(): void
    {
        $host = $this->makeUser();
        $mm = $this->makeTeam($host, $this->makeCourt(), 'TimHost');

        $this->actingAs($host)->patch(route('matchmaking.close', $mm));
        $this->assertSame('matched', $mm->fresh()->status);

        $this->actingAs($host)->patch(route('matchmaking.reopen', $mm));
        $this->assertSame('open', $mm->fresh()->status);
    }
}
