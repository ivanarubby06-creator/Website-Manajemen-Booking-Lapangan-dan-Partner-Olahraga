<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Matchmaking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    // Halaman "Riwayat Booking": tab Akan datang + tab Riwayat, ringkasan, dan filter status
    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'history' ? 'history' : 'upcoming';
        $uid = auth()->id();

        // Pesanan "akan datang" = Pending/Approved, tanggalnya belum lewat, dan
        // (untuk Pending) belum kedaluwarsa karena lewat batas bayar tanpa bukti.
        $upcomingScope = fn ($q) => $q->whereIn('status', ['pending', 'approved'])
            ->whereDate('booking_date', '>=', today())
            ->holdingSlot();

        $query = Booking::with(['court', 'matchmaking.acceptedRequest'])->where('user_id', $uid);

        if ($tab === 'upcoming') {
            $query->where($upcomingScope)->orderBy('booking_date')->orderBy('start_hour');
        } else {
            // Riwayat = semua yang bukan "akan datang" (selesai, lewat, kedaluwarsa, ditolak, dibatalkan)
            $query->whereNot($upcomingScope)
                ->statusFilter($request->input('status'))
                ->orderByDesc('booking_date')->orderByDesc('start_hour');
        }

        $bookings = $query->paginate(10)->withQueryString();

        $counts = [
            'upcoming' => Booking::where('user_id', $uid)->where($upcomingScope)->count(),
            'history'  => Booking::where('user_id', $uid)->whereNot($upcomingScope)->count(),
        ];

        // Ringkasan dihitung dari pesanan yang sudah dikonfirmasi (Approved)
        $approved = Booking::where('user_id', $uid)->where('status', 'approved');
        $stats = [
            'total'    => Booking::where('user_id', $uid)->count(),
            'approved' => (clone $approved)->count(),
            'hours'    => (clone $approved)->sum('duration'),
            'spent'    => (clone $approved)->sum('total_price'),
        ];

        return view('customer.bookings', compact('bookings', 'tab', 'counts', 'stats'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'court_id'      => ['required', 'exists:courts,id'],
            'booking_date'  => ['required', 'date', 'after_or_equal:today'],
            'start_hour'    => ['required', 'integer', 'between:0,23'],
            'duration'      => ['required', 'integer', 'between:1,3'],
            'find_opponent' => ['nullable', 'boolean'],
            'team_name'     => ['required_if:find_opponent,1', 'nullable', 'string', 'max:60'],
            'skill_level'   => ['required_if:find_opponent,1', 'nullable', 'in:pemula,menengah,mahir'],
            'whatsapp'      => ['required_if:find_opponent,1', 'nullable', 'string', 'max:20'],
            'note'          => ['nullable', 'string', 'max:150'],
        ]);

        $booking = DB::transaction(function () use ($data, $request) {
            // Kunci baris lapangan agar dua pemesanan bersamaan untuk lapangan
            // yang sama diproses bergantian (mencegah double booking).
            $court = Court::lockForUpdate()->findOrFail($data['court_id']);

            if (! $court->is_active) {
                throw ValidationException::withMessages(['court_id' => 'Lapangan sedang tidak tersedia.']);
            }

            $start = (int) $data['start_hour'];
            $dur   = (int) $data['duration'];

            if ($start < $court->open_hour || $start + $dur > $court->close_hour) {
                throw ValidationException::withMessages(['start_hour' => 'Jam di luar operasional lapangan.']);
            }

            if (Carbon::parse($data['booking_date'])->setTime($start, 0)->isPast()) {
                throw ValidationException::withMessages(['start_hour' => 'Jam tersebut sudah lewat.']);
            }

            if (Booking::hasConflict($court->id, $data['booking_date'], $start, $dur)) {
                throw ValidationException::withMessages(['start_hour' => 'Jadwal bentrok, jam tersebut baru saja dipesan orang lain.']);
            }

            $booking = Booking::create([
                'code'               => 'BK-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4)),
                'user_id'            => auth()->id(),
                'court_id'           => $court->id,
                'booking_date'       => $data['booking_date'],
                'start_hour'         => $start,
                'duration'           => $dur,
                'total_price'        => $court->price_per_hour * $dur,
                'status'             => 'pending',
                'find_opponent'      => $request->boolean('find_opponent'),
                'payment_expires_at' => now()->addMinutes(config('payment.deadline_minutes')),
            ]);

            // Opsi "Cari Lawan Sparing" -> otomatis dicatat ke tabel matchmakings
            if ($booking->find_opponent) {
                Matchmaking::create([
                    'booking_id'  => $booking->id,
                    'user_id'     => auth()->id(),
                    'team_name'   => $data['team_name'],
                    'skill_level' => $data['skill_level'],
                    'whatsapp'    => $data['whatsapp'],
                    'note'        => $data['note'] ?? null,
                ]);
            }

            return $booking;
        });

        return redirect()->route('bookings.index')
            ->with('success', "Booking {$booking->code} dibuat. Bayar dalam " . config('payment.deadline_minutes') . ' menit agar jadwal tidak hangus.');
    }

    // Halaman pembayaran: ringkasan, batas waktu, pilihan metode, dan unggah bukti
    public function pay(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        $methods = config('payment.methods');

        return view('customer.payment', [
            'booking'  => $booking->load('court'),
            'methods'  => $methods,
            'selected' => $booking->payment_method ?: array_key_first($methods),
        ]);
    }

    // Pelanggan mengunggah bukti transfer (jpg/png/pdf, maks 2 MB) sebelum batas bayar.
    // Setelah bukti masuk, batas waktu dihapus: slot terkunci sampai admin memverifikasi.
    public function uploadProof(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'Bukti hanya bisa diunggah untuk pesanan yang belum dibayar.');
        }

        if ($booking->isPlayDatePast()) {
            return back()->with('error', 'Tanggal main sudah lewat, bukti pembayaran tidak bisa diunggah.');
        }

        if ($booking->isPaymentExpired()) {
            return back()->with('error', 'Batas waktu pembayaran sudah lewat. Pesanan ini kedaluwarsa dan jadwalnya kembali tersedia.');
        }

        $request->validate([
            'proof'          => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'payment_method' => ['nullable', Rule::in(array_keys(config('payment.methods')))],
        ], [
            'proof.required'         => 'Pilih berkas bukti pembayaran dulu.',
            'proof.mimes'            => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'proof.max'              => 'Ukuran berkas maksimal 2 MB.',
            'payment_method.in'      => 'Metode pembayaran tidak dikenal.',
        ]);

        // Ganti berkas lama jika ada
        if ($booking->payment_proof) {
            Storage::disk('public')->delete($booking->payment_proof);
        }

        $path = $request->file('proof')->store('payment-proofs', 'public');

        $booking->update([
            'payment_proof'      => $path,
            'payment_method'     => $request->input('payment_method') ?: $booking->payment_method,
            'payment_expires_at' => null,
        ]);

        return back()->with('success', 'Bukti pembayaran terunggah. Menunggu verifikasi admin.');
    }

    // Pelanggan hanya bisa melihat bukti dari pesanannya sendiri
    public function showProof(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);
        abort_unless($booking->payment_proof && Storage::disk('public')->exists($booking->payment_proof), 404);

        return Storage::disk('public')->response($booking->payment_proof);
    }

    // User boleh membatalkan pesanannya selama masih Pending
    public function cancel(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        if ($booking->status !== 'pending') {
            return back()->with('error', 'Hanya pesanan yang belum dibayar yang bisa dibatalkan.');
        }

        $booking->update(['status' => 'cancelled']);
        optional($booking->matchmaking)->delete();

        return back()->with('success', 'Pesanan dibatalkan, jam kembali tersedia.');
    }
}
