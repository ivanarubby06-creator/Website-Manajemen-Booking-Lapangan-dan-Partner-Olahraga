<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    // Ringkasan: pendapatan, pesanan menunggu, jadwal hari ini
    public function index()
    {
        $stats = [
            'pending'       => Booking::where('status', 'pending')->holdingSlot()->whereDate('booking_date', '>=', today())->count(),
            'today'         => Booking::approved()->whereDate('booking_date', today())->count(),
            'revenue_month' => Booking::approved()
                ->whereYear('booking_date', now()->year)
                ->whereMonth('booking_date', now()->month)
                ->sum('total_price'),
            'revenue_total' => Booking::approved()->sum('total_price'),
        ];

        $pendingBookings = Booking::with(['user', 'court'])
            ->where('status', 'pending')->holdingSlot()
            ->whereDate('booking_date', '>=', today())   // pesanan yang tanggal mainnya lewat tidak perlu dikonfirmasi
            ->latest()->take(10)->get();

        $todayBookings = Booking::with(['user', 'court'])
            ->whereDate('booking_date', today())
            ->whereIn('status', ['approved', 'blocked'])
            ->orderBy('start_hour')->get();

        // Pendapatan 6 bulan terakhir (dihitung di PHP agar netral terhadap jenis database)
        $from = now()->startOfMonth()->subMonths(5);
        $monthly = Booking::approved()->where('booking_date', '>=', $from)->get()
            ->groupBy(fn ($b) => $b->booking_date->format('Y-m'))
            ->map(fn ($g) => $g->sum('total_price'));

        $chart = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $from->copy()->addMonths($i);
            $chart[] = ['label' => $m->translatedFormat('M Y'), 'value' => (int) ($monthly[$m->format('Y-m')] ?? 0)];
        }

        return view('admin.dashboard', compact('stats', 'pendingBookings', 'todayBookings', 'chart'));
    }

    // Bukti pembayaran: hanya admin yang bisa membukanya, lewat rute ini (bukan folder publik)
    public function proof(Booking $booking)
    {
        abort_unless($booking->payment_proof && Storage::disk('public')->exists($booking->payment_proof), 404);

        return Storage::disk('public')->response($booking->payment_proof);
    }

    // Daftar semua pesanan dengan filter status
    public function bookings(Request $request)
    {
        $bookings = Booking::with(['user', 'court'])
            ->statusFilter($request->input('status'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.bookings', compact('bookings'));
    }

    // Konfirmasi pembayaran: Pending -> Approved (slot terkunci permanen)
    public function approve(Booking $booking)
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        if ($booking->isPlayDatePast()) {
            return back()->with('error', 'Tanggal main sudah lewat, pesanan tidak bisa dikonfirmasi.');
        }

        if (! $booking->payment_proof) {
            return back()->with('error', "Pesanan {$booking->code} belum memiliki bukti pembayaran.");
        }

        $booking->update(['status' => 'approved']);

        return back()->with('success', "Pembayaran {$booking->code} dikonfirmasi.");
    }

    // Tolak pesanan: slot dilepas kembali
    public function reject(Booking $booking)
    {
        if ($booking->status !== 'pending') {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        $booking->update(['status' => 'rejected']);
        optional($booking->matchmaking)->delete();

        return back()->with('success', "Pesanan {$booking->code} ditolak.");
    }

    // Halaman kelola block slot (maintenance, turnamen, dll.)
    public function blocks()
    {
        $courts = Court::orderBy('name')->get();
        $blocks = Booking::with('court')->where('status', 'blocked')
            ->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')->orderBy('start_hour')->get();

        return view('admin.blocks', compact('courts', 'blocks'));
    }

    public function storeBlock(Request $request)
    {
        $data = $request->validate([
            'court_id'     => ['required', 'exists:courts,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_hour'   => ['required', 'integer', 'between:0,23'],
            'duration'     => ['required', 'integer', 'between:1,12'],
            'notes'        => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data) {
            $court = Court::lockForUpdate()->findOrFail($data['court_id']);

            if ($data['start_hour'] < $court->open_hour || $data['start_hour'] + $data['duration'] > $court->close_hour) {
                throw ValidationException::withMessages(['start_hour' => 'Jam di luar operasional lapangan.']);
            }

            if (Booking::hasConflict($court->id, $data['booking_date'], $data['start_hour'], $data['duration'])) {
                throw ValidationException::withMessages(['start_hour' => 'Sudah ada pesanan pada rentang jam tersebut. Tolak atau batalkan dulu pesanannya.']);
            }

            Booking::create([
                'code'         => 'BL-' . now()->format('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 4)),
                'user_id'      => null,
                'court_id'     => $court->id,
                'booking_date' => $data['booking_date'],
                'start_hour'   => $data['start_hour'],
                'duration'     => $data['duration'],
                'total_price'  => 0,
                'status'       => 'blocked',
                'notes'        => $data['notes'] ?? null,
            ]);
        });

        return back()->with('success', 'Slot berhasil diblokir.');
    }

    public function destroyBlock(Booking $booking)
    {
        abort_unless($booking->status === 'blocked', 404);
        $booking->delete();

        return back()->with('success', 'Blokir slot dibuka kembali.');
    }

    // Laporan pendapatan per rentang tanggal, dirinci per lapangan
    public function report(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to', now()->toDateString());

        $bookings = Booking::with('court')->approved()
            ->whereBetween('booking_date', [$from, $to])
            ->orderBy('booking_date')->get();

        $perCourt = $bookings->groupBy('court_id')->map(fn ($g) => [
            'court'   => $g->first()->court->name,
            'count'   => $g->count(),
            'hours'   => $g->sum('duration'),
            'revenue' => $g->sum('total_price'),
        ])->values();

        $total = $bookings->sum('total_price');

        return view('admin.report', compact('from', 'to', 'perCourt', 'total', 'bookings'));
    }
}
