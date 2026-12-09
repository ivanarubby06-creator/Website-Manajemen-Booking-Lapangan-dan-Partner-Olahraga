@extends('layouts.app')
@section('title', 'Riwayat Booking')
@section('content')
<h1 class="font-display text-5xl text-pine">Riwayat booking</h1>
<p class="mt-2 text-muted">Daftar pesanan dan status pembayarannya.</p>

{{-- Ringkasan: satu kartu utama, sisanya lebih kecil --}}
<div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
    <div class="bg-pine p-6 text-white sm:row-span-2 lg:col-span-5">
        <div class="text-sm text-white/75">Total pengeluaran</div>
        <div class="font-display mt-2 text-4xl sm:text-5xl">Rp {{ number_format($stats['spent'], 0, ',', '.') }}</div>
        <div class="mt-3 text-sm text-white/75">Dari pesanan yang sudah dikonfirmasi admin.</div>
    </div>
    <div class="bg-white p-5 lg:col-span-2"><div class="text-sm text-muted">Total pesanan</div><div class="font-display mt-2 text-3xl">{{ $stats['total'] }}</div></div>
    <div class="bg-white p-5 lg:col-span-2"><div class="text-sm text-muted">Terkonfirmasi</div><div class="font-display mt-2 text-3xl">{{ $stats['approved'] }}</div></div>
    <div class="bg-white p-5 sm:col-span-2 lg:col-span-3"><div class="text-sm text-muted">Total jam main</div><div class="font-display mt-2 text-3xl">{{ $stats['hours'] }} jam</div></div>
</div>

{{-- Tab: Akan datang / Riwayat --}}
<div class="mt-12 flex flex-wrap items-center justify-between gap-4 border-b border-ink/10">
    <nav class="flex gap-6 text-sm" aria-label="Filter pesanan">
        <a href="{{ route('bookings.index') }}"
           class="-mb-px border-b-2 pb-3 {{ $tab === 'upcoming' ? 'border-turf font-semibold text-pine' : 'border-transparent text-muted hover:text-ink' }}"
           @if($tab === 'upcoming') aria-current="page" @endif>Akan datang ({{ $counts['upcoming'] }})</a>
        <a href="{{ route('bookings.index', ['tab' => 'history']) }}"
           class="-mb-px border-b-2 pb-3 {{ $tab === 'history' ? 'border-turf font-semibold text-pine' : 'border-transparent text-muted hover:text-ink' }}"
           @if($tab === 'history') aria-current="page" @endif>Riwayat ({{ $counts['history'] }})</a>
    </nav>

    @if($tab === 'history')
        <form method="GET" class="pb-3">
            <input type="hidden" name="tab" value="history">
            <label for="filter-status" class="sr-only">Filter status</label>
            <select id="filter-status" name="status" onchange="this.form.submit()" class="tap rounded-sm border border-ink/20 bg-white px-3 py-1.5 text-sm">
                <option value="">Semua status</option>
                @foreach(['approved' => 'Lunas', 'selesai' => 'Selesai', 'batal' => 'Batal', 'pending' => 'Kedaluwarsa', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $v => $l)
                    <option value="{{ $v }}" {{ request('status') == $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </form>
    @endif
</div>

@php
    // Label dan warna status. Nilainya dari $b->display_status (kolom DB tidak diubah);
    // 'verifying' = pending yang sudah ada bukti.
    $label  = ['pending' => 'Menunggu bayar', 'approved' => 'Lunas', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'expired' => 'Kedaluwarsa', 'verifying' => 'Menunggu verifikasi', 'selesai' => 'Selesai', 'batal' => 'Batal'];
    $accent = ['pending' => 'border-score', 'approved' => 'border-turf', 'selesai' => 'border-turf', 'rejected' => 'border-red-600', 'cancelled' => 'border-ink/20', 'expired' => 'border-ink/20', 'batal' => 'border-ink/20'];
@endphp

<div class="mt-6 space-y-4">
@forelse($bookings as $b)
    @php
        $isPast = $b->isPlayDatePast();
        $state  = $b->display_status === 'kedaluwarsa' ? 'expired' : $b->display_status;
        if ($state === 'pending' && $b->payment_proof) { $state = 'verifying'; }
        $canAct = ! $isPast;   // tombol aksi hanya untuk pesanan yang belum lewat
        $stepDone = in_array($state, ['approved', 'selesai']) ? 3 : ($state === 'verifying' ? 2 : ($state === 'pending' ? 1 : 0));
        $segment  = fn ($i) => $i <= $stepDone ? 'bg-turf' : 'bg-ink/10';
    @endphp

    <article class="grid gap-6 border-l-4 bg-white p-5 sm:p-6 md:grid-cols-12 {{ $accent[$state] ?? 'border-ink/20' }}">
        <div class="md:col-span-7">
            <div class="font-display text-2xl text-ink">{{ $b->court->name }}</div>
            <div class="mt-1 text-sm text-ink/80">{{ $b->booking_date->translatedFormat('l, d F Y') }}, {{ $b->time_range }} ({{ $b->duration }} jam)</div>
            <div class="mt-1 text-xs text-muted">{{ $b->code }}, dipesan {{ $b->created_at->translatedFormat('d M Y H:i') }}</div>
            <div class="mt-4 text-sm text-muted">Total <span class="font-display ml-1 text-lg text-pine">Rp {{ number_format($b->total_price, 0, ',', '.') }}</span>
                @if($b->payment_method_label) <span class="ml-2">via {{ $b->payment_method_label }}</span> @endif
            </div>
        </div>

        <div class="md:col-span-5 md:text-right">
            <span class="inline-flex rounded-sm px-2.5 py-1 text-xs font-semibold
                {{ in_array($state, ['approved', 'selesai']) ? 'bg-green-100 text-green-900' : '' }}
                {{ $state === 'pending' ? 'bg-amber-100 text-amber-900' : '' }}
                {{ $state === 'verifying' ? 'bg-indigo-100 text-indigo-900' : '' }}
                {{ in_array($state, ['rejected']) ? 'bg-red-100 text-red-900' : '' }}
                {{ in_array($state, ['cancelled', 'expired', 'batal']) ? 'bg-ink/10 text-ink/70' : '' }}">{{ $label[$state] ?? $state }}</span>

            {{-- Bilah progres pembayaran: bayar, verifikasi, lunas --}}
            @if(in_array($state, ['pending', 'verifying', 'approved', 'selesai']))
                <div class="mt-4 md:ml-auto md:max-w-xs" aria-label="Progres pembayaran">
                    <div class="grid grid-cols-3 gap-1">
                        <span class="h-1.5 {{ $segment(1) }}"></span>
                        <span class="h-1.5 {{ $segment(2) }}"></span>
                        <span class="h-1.5 {{ $segment(3) }}"></span>
                    </div>
                    <div class="mt-1.5 grid grid-cols-3 gap-1 text-[11px] text-muted">
                        <span>Bayar</span><span>Verifikasi</span><span>Lunas</span>
                    </div>
                </div>
            @endif

            @if($state === 'pending' && $b->payment_expires_at && $canAct)
                <p class="mt-3 text-sm text-ink/80">Sisa waktu bayar:
                    <span class="font-display font-semibold text-pine" data-deadline="{{ $b->payment_expires_at->toIso8601String() }}"><span data-countdown>--:--</span></span>
                </p>
            @endif

            @if($state === 'expired')
                <p class="mt-3 text-sm text-muted">Batas bayar sudah lewat. Jam ini kembali tersedia untuk dipesan.</p>
            @endif

            <div class="mt-4 flex flex-wrap gap-2 md:justify-end">
                @if($b->canPay() && $canAct)
                    <a href="{{ route('bookings.pay', $b) }}" class="btn btn-primary px-4 py-2 text-sm">{{ $b->payment_proof ? 'Ubah bukti' : 'Bayar sekarang' }}</a>
                @endif

                @if($b->payment_proof)
                    <a href="{{ route('bookings.proof.show', $b) }}" target="_blank" rel="noopener" class="btn btn-line px-4 py-2 text-sm text-pine">Lihat bukti</a>
                @endif

                @if($b->status === 'pending' && $canAct)
                    <form method="POST" action="{{ route('bookings.cancel', $b) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                        @csrf @method('PATCH')
                        <button class="btn px-4 py-2 text-sm text-red-700 ring-1 ring-red-300 hover:bg-red-50">Batalkan</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Sparing --}}
        @if($b->matchmaking || (in_array($b->status, ['pending', 'approved']) && $canAct))
            <div class="md:col-span-12">
                @if($b->matchmaking)
                    <div class="bg-mist p-4 text-sm">
                        Sparing: <b>{{ $b->matchmaking->team_name }}</b>, level {{ $b->matchmaking->skill_level }},
                        {{ $b->matchmaking->status === 'open' ? 'masih mencari lawan' : 'sudah dapat lawan' }}
                        @if($b->matchmaking->acceptedRequest)
                            <div class="mt-1">Lawan: <b>{{ $b->matchmaking->acceptedRequest->team_name }}</b>
                                ({{ $b->matchmaking->acceptedRequest->skill_level }}),
                                <a href="{{ $b->matchmaking->acceptedRequest->whatsapp_link }}" target="_blank" rel="noopener" class="font-medium text-turf underline underline-offset-4">hubungi via WhatsApp</a></div>
                        @endif
                        @if($b->matchmaking->status === 'open' && $canAct)
                            <form method="POST" action="{{ route('matchmaking.close', $b->matchmaking) }}" class="mt-2 inline">
                                @csrf @method('PATCH')
                                <button class="font-medium text-turf underline underline-offset-4">Tandai sudah dapat lawan</button>
                            </form>
                        @endif
                    </div>
                @else
                    <details class="text-sm">
                        <summary class="tap cursor-pointer font-medium text-turf">Cari lawan sparing</summary>
                        <form method="POST" action="{{ route('matchmaking.store', $b) }}" class="mt-3 grid gap-2 sm:grid-cols-3">
                            @csrf
                            <input name="team_name" placeholder="Nama tim" required class="tap rounded-sm border border-ink/20 px-3 py-2">
                            <select name="skill_level" class="tap rounded-sm border border-ink/20 bg-white px-3 py-2">
                                <option value="pemula">Pemula</option><option value="menengah">Menengah</option><option value="mahir">Mahir</option>
                            </select>
                            <input name="whatsapp" placeholder="No. WhatsApp (08xxxxxxxxxx)" inputmode="tel" autocomplete="off" required class="tap rounded-sm border border-ink/20 px-3 py-2">
                            <input name="note" placeholder="Catatan (opsional)" class="tap rounded-sm border border-ink/20 px-3 py-2 sm:col-span-2">
                            <button class="btn btn-primary px-4 py-2 text-sm">Buka sparing</button>
                        </form>
                    </details>
                @endif
            </div>
        @endif
    </article>
@empty
    <p class="bg-white p-8 text-muted">
        @if($tab === 'upcoming')
            Belum ada pesanan yang akan datang. <a href="{{ route('home') }}" class="font-medium text-turf underline underline-offset-4">Cari lapangan</a>
        @else
            Belum ada riwayat pesanan.
        @endif
    </p>
@endforelse
</div>

<div class="mt-8">{{ $bookings->links() }}</div>
@endsection
