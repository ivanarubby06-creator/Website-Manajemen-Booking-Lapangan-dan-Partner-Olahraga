@extends('layouts.admin')
@section('title', 'Laporan Pendapatan')
@section('content')
<h1 class="font-display text-4xl text-pine mb-5">Laporan pendapatan</h1>

<form method="GET" class="flex flex-wrap items-end gap-3 mb-5">
    <div><label class="block text-xs mb-1">Dari</label><input type="date" name="from" value="{{ $from }}" class="border rounded px-3 py-1.5"></div>
    <div><label class="block text-xs mb-1">Sampai</label><input type="date" name="to" value="{{ $to }}" class="border rounded px-3 py-1.5"></div>
    <button class="bg-turf text-white rounded px-4 py-2 text-sm">Tampilkan</button>
    <button type="button" onclick="window.print()" class="border rounded px-4 py-2 text-sm">Cetak</button>
</form>

<div class="bg-white rounded-sm shadow-sm p-5 mb-6">
    <div class="text-sm text-slate-500">Total pendapatan (pesanan lunas)</div>
    <div class="font-display text-4xl text-pine">Rp {{ number_format($total, 0, ',', '.') }}</div>
</div>

<div class="bg-white rounded-sm shadow-sm overflow-x-auto mb-6">
    <table class="w-full text-sm">
        <thead class="text-left text-slate-500 border-b"><tr><th class="p-3">Lapangan</th><th class="p-3">Jumlah booking</th><th class="p-3">Total jam</th><th class="p-3">Pendapatan</th></tr></thead>
        <tbody>
        @forelse($perCourt as $r)
            <tr class="border-b last:border-0">
                <td class="p-3">{{ $r['court'] }}</td><td class="p-3">{{ $r['count'] }}</td><td class="p-3">{{ $r['hours'] }}</td>
                <td class="p-3">Rp {{ number_format($r['revenue'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-6 text-slate-500">Tidak ada transaksi pada rentang ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="bg-white rounded-sm shadow-sm overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-slate-500 border-b"><tr><th class="p-3">Tanggal</th><th class="p-3">Kode</th><th class="p-3">Lapangan</th><th class="p-3">Jam</th><th class="p-3">Total</th></tr></thead>
        <tbody>
        @foreach($bookings as $b)
            <tr class="border-b last:border-0">
                <td class="p-3">{{ $b->booking_date->format('d M Y') }}</td><td class="p-3 text-xs">{{ $b->code }}</td>
                <td class="p-3">{{ $b->court->name }}</td><td class="p-3">{{ $b->time_range }}</td>
                <td class="p-3">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
