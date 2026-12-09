<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Beranda: katalog lapangan (bisa difilter berdasarkan jenis olahraga)
    public function index(Request $request)
    {
        $courts = Court::where('is_active', true)
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->orderBy('type')->orderBy('name')
            ->get();

        // Papan skor: sisa jam kosong hari ini per lapangan (data langsung dari jadwal)
        $today = today()->toDateString();
        $scoreboard = $courts->map(fn ($c) => [
            'name'  => $c->name,
            'free'  => collect($c->slotsFor($today))->where('status', 'free')->count(),
            'hours' => $c->close_hour - $c->open_hour,
        ])->values();

        return view('customer.home', compact('courts', 'scoreboard'));
    }

    // Detail lapangan + grid jam untuk tanggal terpilih (default: hari ini)
    public function show(Request $request, Court $court)
    {
        abort_unless($court->is_active, 404);

        $date = $request->input('date', today()->toDateString());
        if (! strtotime($date) || $date < today()->toDateString()) {
            $date = today()->toDateString();
        }

        $slots = $court->slotsFor($date);

        return view('customer.court', compact('court', 'date', 'slots'));
    }
}
