<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\MatchRequest;
use App\Models\Matchmaking;
use Illuminate\Http\Request;

class MatchmakingController extends Controller
{
    // Menu "Cari Lawan" (publik): tim dari booking Approved yang belum lewat.
    // Tim yang sudah punya lawan tetap tampil dengan keterangan "Sudah ada lawan".
    // Filter: olahraga, level, tanggal, status, nama tim.
    public function index(Request $request)
    {
        $matches = Matchmaking::with(['booking.court', 'acceptedRequest'])->withCount('pendingRequests')
            ->whereIn('status', ['open', 'matched'])
            // tim milik sendiri tampil di bagian "Booking Saya" paling atas, bukan di daftar umum
            ->when(auth()->check(), fn ($q) => $q->where('user_id', '!=', auth()->id()))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->whereHas('booking', function ($q) use ($request) {
                $q->where('status', 'approved')
                  ->whereDate('booking_date', '>=', today())
                  ->when($request->filled('date'), fn ($b) => $b->whereDate('booking_date', $request->date))
                  ->when($request->filled('type'), fn ($b) => $b->whereHas('court', fn ($c) => $c->where('type', $request->type)));
            })
            ->when($request->filled('level'), fn ($q) => $q->where('skill_level', $request->level))
            ->when($request->filled('q'), fn ($q) => $q->where('team_name', 'like', '%' . $request->q . '%'))
            ->get()
            // yang masih mencari lawan di atas, lalu urut tanggal dan jam
            ->sortBy(fn ($m) => ($m->status === 'open' ? '0' : '1')
                . $m->booking->booking_date->format('Ymd') . sprintf('%02d', $m->booking->start_hour))
            ->values();

        // "Booking Saya": booking saya yang mencari lawan (termasuk yang menunggu verifikasi)
        // dan tim yang saya pilih sebagai lawan. Tampil paling atas.
        $mine    = collect();
        $picked  = collect();
        $applied = collect();
        if (auth()->check() && auth()->user()->role === 'user') {
            $uid = auth()->id();

            $mine = Matchmaking::with(['booking.court', 'acceptedRequest', 'pendingRequests'])
                ->where('user_id', $uid)
                ->whereHas('booking', fn ($q) => $q->whereIn('status', ['pending', 'approved', 'rejected'])
                    ->whereDate('booking_date', '>=', today()))
                ->get()
                ->sortBy(fn ($m) => $m->booking->booking_date->format('Ymd') . sprintf('%02d', $m->booking->start_hour))
                ->values();

            $picked = MatchRequest::with('matchmaking.booking.court')
                ->where('challenger_id', $uid)
                ->whereIn('status', ['pending', 'accepted'])
                ->whereHas('matchmaking.booking', fn ($q) => $q->whereDate('booking_date', '>=', today()))
                ->latest()->get();

            // tim yang sudah saya ajukan, supaya tombol ajukan tidak tampil lagi
            $applied = $picked->pluck('matchmaking_id');
        }

        return view('customer.matchmaking.index', compact('matches', 'mine', 'picked', 'applied'));
    }

    // Membuka sparing untuk booking yang sudah ada (jika tadi lupa dicentang)
    public function store(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        if (! in_array($booking->status, ['pending', 'approved']) || $booking->matchmaking) {
            return back()->with('error', 'Sparing tidak dapat dibuka untuk pesanan ini.');
        }

        $data = $request->validate([
            'team_name'   => ['required', 'string', 'max:60'],
            'skill_level' => ['required', 'in:pemula,menengah,mahir'],
            'whatsapp'    => ['required', 'string', 'max:20'],
            'note'        => ['nullable', 'string', 'max:150'],
        ]);

        $booking->update(['find_opponent' => true]);
        $booking->matchmaking()->create($data + ['user_id' => auth()->id()]);

        return back()->with('success', 'Sparing dibuka. Tim Anda tampil di daftar setelah admin mengonfirmasi pesanan.');
    }

    // Tandai sparing sudah dapat lawan -> hilang dari lobby
    public function close(Matchmaking $matchmaking)
    {
        abort_unless($matchmaking->user_id === auth()->id(), 403);

        $matchmaking->update(['status' => 'matched']);
        // lawan didapat di luar aplikasi: pengajuan yang masih menunggu ditolak
        $matchmaking->requests()->where('status', 'pending')->update(['status' => 'rejected']);

        return back()->with('success', 'Sparing ditandai sudah dapat lawan.');
    }

    // Buka lagi pencarian lawan (mis. lawan batal): lepas lawan lama jika ada
    public function reopen(Matchmaking $matchmaking)
    {
        abort_unless($matchmaking->user_id === auth()->id(), 403);

        if ($matchmaking->status !== 'matched') {
            return back()->with('error', 'Tim ini masih mencari lawan.');
        }

        $matchmaking->requests()->where('status', 'accepted')->update(['status' => 'cancelled']);
        $matchmaking->update(['status' => 'open']);

        return back()->with('success', 'Pencarian lawan dibuka lagi. Tim Anda kembali tampil di menu Cari Lawan.');
    }
}
