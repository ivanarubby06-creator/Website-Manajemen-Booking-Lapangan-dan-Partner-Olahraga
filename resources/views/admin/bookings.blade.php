@extends('layouts.admin')
@section('title', 'Pesanan')
@section('content')
@php
    $statusLabel = ['pending' => 'Menunggu bayar', 'approved' => 'Lunas', 'selesai' => 'Selesai', 'batal' => 'Batal', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'blocked' => 'Diblokir'];
@endphp
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="font-display text-5xl text-pine">Semua pesanan</h1>
        <p class="mt-2 text-sm text-muted">Konfirmasi pesanan setelah bukti bayar diperiksa.</p>
    </div>
    <form method="GET">
        <label for="status-filter" class="sr-only">Filter status</label>
        <select id="status-filter" name="status" onchange="this.form.submit()" class="tap rounded-sm border border-ink/20 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach($statusLabel as $v => $l)
                <option value="{{ $v }}" {{ request('status') == $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="overflow-x-auto bg-white shadow-sm">
    <table class="w-full text-sm">
        <thead class="border-b border-ink/10 text-left text-muted">
            <tr>
                <th class="p-3 font-medium">Kode</th>
                <th class="p-3 font-medium">Pemesan</th>
                <th class="p-3 font-medium">Lapangan</th>
                <th class="p-3 font-medium">Jadwal</th>
                <th class="p-3 font-medium">Total</th>
                <th class="p-3 font-medium">Metode</th>
                <th class="p-3 font-medium">Status</th>
                <th class="p-3 font-medium"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody>
        @forelse($bookings as $b)
            @php
                $ds      = $b->display_status;   // selesai | batal | kedaluwarsa | status asli
                $expired = $ds === 'kedaluwarsa';
                $state   = $expired ? 'Kedaluwarsa' : ($statusLabel[$ds] ?? ucfirst($ds));
            @endphp
            <tr class="border-b border-ink/5 last:border-0 align-top">
                <td class="p-3 text-xs text-muted">{{ $b->code }}</td>
                <td class="p-3">{{ $b->user->name ?? '-' }}</td>
                <td class="p-3">{{ $b->court->name }}</td>
                <td class="p-3">{{ $b->booking_date->format('d M Y') }}, {{ $b->time_range }}</td>
                <td class="p-3">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                <td class="p-3">{{ $b->payment_method_label ?? '-' }}</td>
                <td class="p-3">
                    <span class="inline-flex rounded-sm px-2 py-0.5 text-xs font-semibold
                        {{ in_array($ds, ['approved', 'selesai']) ? 'bg-green-100 text-green-900' : '' }}
                        {{ $ds === 'pending' ? 'bg-amber-100 text-amber-900' : '' }}
                        {{ in_array($ds, ['kedaluwarsa', 'batal', 'cancelled', 'blocked']) ? 'bg-ink/10 text-ink/70' : '' }}
                        {{ $ds === 'rejected' ? 'bg-red-100 text-red-900' : '' }}">{{ $state }}</span>
                </td>
                <td class="p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($b->payment_proof)
                            <a href="{{ route('admin.bookings.proof', $b) }}" target="_blank" rel="noopener" class="font-medium text-turf underline underline-offset-4">Lihat bukti</a>
                        @elseif($b->status === 'pending' && ! $expired)
                            <span class="text-xs text-amber-800">Belum ada bukti</span>
                        @endif

                        @if($b->status === 'pending')
                            @if($expired)
                                <span class="text-xs text-muted">Batas bayar lewat, belum ada bukti</span>
                            @else
                                <form method="POST" action="{{ route('admin.bookings.approve', $b) }}">@csrf @method('PATCH')
                                    <button class="btn btn-primary px-3 py-1 text-xs disabled:opacity-40" {{ $b->payment_proof ? '' : 'disabled' }}>Konfirmasi</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.bookings.reject', $b) }}" onsubmit="return confirm('Tolak pesanan ini?')">@csrf @method('PATCH')
                                <button class="px-3 py-1 text-xs text-red-700 ring-1 ring-red-300 hover:bg-red-50">Tolak</button>
                            </form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-6 text-muted">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
