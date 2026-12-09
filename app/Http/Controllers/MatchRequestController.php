<?php

namespace App\Http\Controllers;

use App\Models\MatchRequest;
use App\Models\Matchmaking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Menu "Cari Lawan": beberapa user boleh mengajukan diri sebagai lawan selama tim belum
// punya lawan. Kapten tim menyetujui satu pengajuan; pengajuan lain otomatis ditolak.
class MatchRequestController extends Controller
{
    // Halaman "Lawan Saya": tim saya + pengajuan yang masuk, dan pengajuan yang saya kirim
    public function index()
    {
        $uid = auth()->id();

        $teams = Matchmaking::with(['booking.court', 'acceptedRequest', 'pendingRequests'])
            ->where('user_id', $uid)
            ->whereHas('booking', fn ($q) => $q->where('status', 'approved'))
            ->get()
            ->sortByDesc(fn ($m) => $m->booking->booking_date->format('Ymd') . sprintf('%02d', $m->booking->start_hour))
            ->values();

        $picked = MatchRequest::with('matchmaking.booking.court')
            ->where('challenger_id', $uid)
            ->orderByRaw("CASE status WHEN 'accepted' THEN 0 WHEN 'pending' THEN 1 ELSE 2 END")
            ->latest()->get();

        return view('customer.opponents', compact('teams', 'picked'));
    }

    // Ajukan diri sebagai lawan. Banyak orang boleh mengajukan ke tim yang sama selama
    // tim belum punya lawan; satu orang hanya boleh punya satu pengajuan aktif per tim.
    public function store(Request $request, Matchmaking $matchmaking)
    {
        $data = $request->validate([
            'team_name'   => ['required', 'string', 'max:60'],
            'skill_level' => ['required', 'in:pemula,menengah,mahir'],
            'whatsapp'    => ['required', 'string', 'max:20'],
            'message'     => ['nullable', 'string', 'max:150'],
        ], [
            'team_name.required' => 'Nama tim Anda wajib diisi.',
            'whatsapp.required'  => 'Nomor WhatsApp kapten wajib diisi.',
        ]);

        $galat = DB::transaction(function () use ($matchmaking, $data) {
            $mm      = Matchmaking::with('booking')->lockForUpdate()->findOrFail($matchmaking->id);
            $booking = $mm->booking;

            if ($mm->user_id === auth()->id()) {
                return 'Anda tidak bisa mengajukan diri ke tim Anda sendiri.';
            }

            if ($mm->status === 'matched') {
                return 'Tim ini baru saja mendapat lawan. Pilih tim lain.';
            }

            if ($mm->status !== 'open' || $booking->status !== 'approved' || $booking->booking_date->lt(today())) {
                return 'Tim ini sudah tidak mencari lawan.';
            }

            $sudah = MatchRequest::where('matchmaking_id', $mm->id)
                ->where('challenger_id', auth()->id())
                ->whereIn('status', ['pending', 'accepted'])
                ->exists();
            if ($sudah) {
                return 'Anda sudah mengajukan diri ke tim ini. Tunggu persetujuan kaptennya.';
            }

            MatchRequest::create($data + [
                'matchmaking_id' => $mm->id,
                'challenger_id'  => auth()->id(),
                'status'         => 'pending',
            ]);

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        return redirect()->route('matchmaking.index')
            ->with('success', "Pengajuan terkirim ke tim {$matchmaking->team_name}. Menunggu persetujuan kapten. Anda bisa membatalkannya kapan saja.");
    }

    // Kapten tim menyetujui satu pengajuan -> lawan terpasang, pengajuan lain otomatis ditolak
    public function approve(MatchRequest $matchRequest)
    {
        $uid = auth()->id();

        $galat = DB::transaction(function () use ($matchRequest, $uid) {
            $mm = Matchmaking::with('booking')->lockForUpdate()->findOrFail($matchRequest->matchmaking_id);
            abort_unless($mm->user_id === $uid, 403);

            $req = MatchRequest::lockForUpdate()->findOrFail($matchRequest->id);

            if ($req->status !== 'pending') {
                return 'Pengajuan ini sudah tidak aktif.';
            }
            if ($mm->status !== 'open') {
                return 'Tim Anda sudah punya lawan. Buka lagi pencarian lawan jika ingin mengganti.';
            }
            if ($mm->booking->status !== 'approved' || $mm->booking->booking_date->lt(today())) {
                return 'Jadwal tim ini sudah tidak berlaku.';
            }

            $req->update(['status' => 'accepted']);
            $mm->update(['status' => 'matched']);
            MatchRequest::where('matchmaking_id', $mm->id)->where('status', 'pending')->update(['status' => 'rejected']);

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        return back()->with('success', "Tim {$matchRequest->team_name} sudah jadi lawan Anda. Hubungi kaptennya lewat WhatsApp untuk mengatur jadwal.");
    }

    // Kapten tim menolak satu pengajuan; tim tetap mencari lawan
    public function reject(MatchRequest $matchRequest)
    {
        abort_unless($matchRequest->matchmaking->user_id === auth()->id(), 403);

        if ($matchRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah tidak aktif.');
        }

        $matchRequest->update(['status' => 'rejected']);

        return back()->with('success', 'Pengajuan ditolak. Tim Anda tetap mencari lawan.');
    }

    // Pengaju membatalkan pengajuannya (menunggu atau sudah disetujui); kapten boleh melepas lawan terpasang.
    // Jika lawan terpasang dilepas, tim kembali tampil sebagai pencari lawan.
    public function release(MatchRequest $matchRequest)
    {
        $mm  = $matchRequest->matchmaking;
        $uid = auth()->id();

        $isChallenger = $matchRequest->challenger_id === $uid;
        abort_unless($isChallenger || $mm->user_id === $uid, 403);

        if (! in_array($matchRequest->status, ['pending', 'accepted'], true)) {
            return back()->with('error', 'Pengajuan ini sudah tidak aktif.');
        }
        if ($matchRequest->status === 'pending' && ! $isChallenger) {
            return back()->with('error', 'Gunakan tombol Tolak untuk pengajuan yang masuk.');
        }

        $wasAccepted = $matchRequest->status === 'accepted';

        DB::transaction(function () use ($matchRequest, $mm, $wasAccepted) {
            $matchRequest->update(['status' => 'cancelled']);
            if ($wasAccepted) {
                $mm->update(['status' => 'open']);
            }
        });

        return back()->with('success', $wasAccepted
            ? 'Lawan dilepas. Tim kembali tampil sebagai pencari lawan.'
            : 'Pengajuan dibatalkan.');
    }
}
