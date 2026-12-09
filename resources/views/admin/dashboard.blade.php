@extends('layouts.admin')
@section('title', 'Ringkasan')
@section('content')
<h1 class="font-display text-5xl text-pine">Ringkasan</h1>
<p class="mt-2 text-sm text-muted">Pesanan yang perlu diperiksa dan pendapatan bulan ini.</p>

{{-- Angka utama: pendapatan bulan ini ditonjolkan --}}
<div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
    <div class="bg-pine p-6 text-white lg:col-span-5">
        <div class="text-sm text-white/75">Pendapatan bulan ini</div>
        <div class="font-display mt-2 text-4xl">Rp {{ number_format($stats['revenue_month'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white p-5 lg:col-span-2"><div class="text-sm text-muted">Menunggu konfirmasi</div><div class="font-display mt-2 text-4xl">{{ $stats['pending'] }}</div></div>
    <div class="bg-white p-5 lg:col-span-2"><div class="text-sm text-muted">Main hari ini</div><div class="font-display mt-2 text-4xl">{{ $stats['today'] }}</div></div>
    <div class="bg-white p-5 sm:col-span-2 lg:col-span-3"><div class="text-sm text-muted">Total pendapatan</div><div class="font-display mt-2 text-3xl">Rp {{ number_format($stats['revenue_total'], 0, ',', '.') }}</div></div>
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <section class="bg-white p-5 sm:p-6">
        <h2 class="font-display text-2xl text-pine">Pesanan menunggu konfirmasi</h2>
        <div class="mt-3">
        @forelse($pendingBookings as $b)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-ink/10 py-4 text-sm">
                <div>
                    <div class="font-medium">{{ $b->court->name }}, {{ $b->booking_date->format('d M Y') }}, {{ $b->time_range }}</div>
                    <div class="mt-0.5 text-muted">{{ $b->user->name ?? '-' }}, Rp {{ number_format($b->total_price, 0, ',', '.') }}@if($b->payment_method_label), {{ $b->payment_method_label }}@endif</div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($b->payment_proof)
                        <a href="{{ route('admin.bookings.proof', $b) }}" target="_blank" rel="noopener" class="font-medium text-turf underline underline-offset-4">Lihat bukti</a>
                    @else
                        <span class="text-xs text-amber-800">Belum ada bukti</span>
                    @endif
                    <form method="POST" action="{{ route('admin.bookings.approve', $b) }}">@csrf @method('PATCH')
                        <button class="btn btn-primary px-3 py-1 text-xs disabled:opacity-40" {{ $b->payment_proof ? '' : 'disabled' }}>Konfirmasi Pembayaran</button>
                    </form>
                    <form method="POST" action="{{ route('admin.bookings.reject', $b) }}" onsubmit="return confirm('Tolak pesanan ini?')">@csrf @method('PATCH')
                        <button class="px-3 py-1 text-xs text-red-700 ring-1 ring-red-300 hover:bg-red-50">Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="py-4 text-sm text-muted">Tidak ada pesanan yang menunggu.</p>
        @endforelse
        </div>
    </section>

    <section class="bg-white p-5 sm:p-6">
        <h2 class="font-display text-2xl text-pine">Jadwal hari ini</h2>
        <div class="mt-3">
        @forelse($todayBookings as $b)
            <div class="flex justify-between gap-3 border-t border-ink/10 py-3 text-sm">
                <span>{{ $b->time_range }}, {{ $b->court->name }}</span>
                <span class="text-muted">{{ $b->status === 'blocked' ? 'Diblokir' : ($b->user->name ?? '-') }}</span>
            </div>
        @empty
            <p class="py-4 text-sm text-muted">Belum ada jadwal terkonfirmasi hari ini.</p>
        @endforelse
        </div>
    </section>
</div>

<section class="mt-6 bg-white p-5 sm:p-6">
    <h2 class="font-display text-2xl text-pine">Pendapatan 6 bulan terakhir</h2>
    @php $max = max(1, collect($chart)->max('value')); @endphp
    <div class="mt-4 space-y-3">
    @foreach($chart as $c)
        <div class="flex items-center gap-3 text-sm">
            <div class="w-24 shrink-0 text-muted">{{ $c['label'] }}</div>
            <div class="h-5 flex-1 bg-mist"><div class="h-5 bg-turf" style="width: {{ $c['value'] / $max * 100 }}%"></div></div>
            <div class="w-36 shrink-0 text-right">Rp {{ number_format($c['value'], 0, ',', '.') }}</div>
        </div>
    @endforeach
    </div>
</section>
@endsection
